package br.com.garimpo.service;

import br.com.garimpo.dto.PayoutRequest;
import br.com.garimpo.dto.PayoutResponse;
import br.com.garimpo.dto.PayoutStatusRequest;
import br.com.garimpo.entity.Contato;
import br.com.garimpo.entity.Payout;
import br.com.garimpo.entity.PayoutStatus;
import br.com.garimpo.entity.Produto;
import br.com.garimpo.entity.ProdutoStatus;
import br.com.garimpo.exception.BusinessRuleException;
import br.com.garimpo.exception.ConflictException;
import br.com.garimpo.exception.ResourceNotFoundException;
import br.com.garimpo.repository.ContatoRepository;
import br.com.garimpo.repository.PayoutRepository;
import br.com.garimpo.repository.ProdutoRepository;
import java.math.BigDecimal;
import java.math.RoundingMode;
import java.time.Instant;
import java.util.List;
import java.util.Map;
import java.util.Set;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

@Service
public class PayoutService {

    private static final Map<PayoutStatus, Set<PayoutStatus>> TRANSICOES = Map.of(
            PayoutStatus.PENDENTE, Set.of(PayoutStatus.INICIADO, PayoutStatus.CONTESTADO),
            PayoutStatus.INICIADO, Set.of(PayoutStatus.PAGO, PayoutStatus.CONTESTADO),
            PayoutStatus.PAGO, Set.of(PayoutStatus.CONFIRMADO, PayoutStatus.CONTESTADO),
            PayoutStatus.CONFIRMADO, Set.of(),
            PayoutStatus.CONTESTADO, Set.of()
    );

    private final PayoutRepository payoutRepository;
    private final ProdutoRepository produtoRepository;
    private final ContatoRepository contatoRepository;

    public PayoutService(PayoutRepository payoutRepository, ProdutoRepository produtoRepository,
                         ContatoRepository contatoRepository) {
        this.payoutRepository = payoutRepository;
        this.produtoRepository = produtoRepository;
        this.contatoRepository = contatoRepository;
    }

    @Transactional(readOnly = true)
    public List<PayoutResponse> listar() {
        return payoutRepository.findAll().stream().map(this::paraResposta).toList();
    }

    @Transactional(readOnly = true)
    public PayoutResponse buscar(Long id) {
        return paraResposta(obter(id));
    }

    @Transactional(readOnly = true)
    public List<PayoutResponse> listarPorProduto(Long produtoId) {
        obterProduto(produtoId);
        return payoutRepository.findByProdutoIdOrderByCriadoEmDescIdDesc(produtoId)
                .stream().map(this::paraResposta).toList();
    }

    @Transactional(readOnly = true)
    public List<PayoutResponse> listarPorContato(Long contatoId) {
        obterContato(contatoId);
        return payoutRepository.findByContatoIdOrderByCriadoEmDescIdDesc(contatoId)
                .stream().map(this::paraResposta).toList();
    }

    @Transactional
    public PayoutResponse criar(PayoutRequest request) {
        Contato contato = obterContato(request.contatoId());
        Produto produto = obterProduto(request.produtoId());
        validarElegibilidade(contato, produto);
        if (payoutRepository.existsByProdutoId(produto.getId())) {
            throw new ConflictException("Ja existe um repasse para este produto.");
        }
        if (request.status() != null && request.status() != PayoutStatus.PENDENTE) {
            throw new BusinessRuleException("Um novo repasse deve iniciar com status PENDENTE.");
        }

        BigDecimal percentual = produto.getPercentualConsignante();
        BigDecimal valor = produto.getPreco().multiply(percentual)
                .divide(new BigDecimal("100"), 2, RoundingMode.HALF_UP);
        Payout payout = new Payout(contato, produto, produto.getPreco(), percentual, valor);
        payout.atualizarPagamento(PayoutStatus.PENDENTE, limpar(request.metodoPagamento()),
                limpar(request.comprovanteReferencia()), limpar(request.notaFiscalReferencia()));
        return paraResposta(payoutRepository.save(payout));
    }

    @Transactional
    public PayoutResponse atualizar(Long id, PayoutRequest request) {
        Payout payout = obter(id);
        if (!payout.getContato().getId().equals(request.contatoId())
                || !payout.getProduto().getId().equals(request.produtoId())) {
            throw new BusinessRuleException(
                    "O contato e o produto de um repasse existente nao podem ser substituidos.");
        }

        String metodo = limpar(request.metodoPagamento());
        String comprovante = limpar(request.comprovanteReferencia());
        String notaFiscal = limpar(request.notaFiscalReferencia());
        atualizarStatus(payout, request.status() == null ? payout.getStatus() : request.status(),
                metodo, comprovante, notaFiscal);
        return paraResposta(payoutRepository.save(payout));
    }

    @Transactional
    public PayoutResponse atualizarStatus(Long id, PayoutStatusRequest request) {
        Payout payout = obter(id);
        String metodo = request.metodoPagamento() == null
                ? payout.getMetodoPagamento() : limpar(request.metodoPagamento());
        String comprovante = request.comprovanteReferencia() == null
                ? payout.getComprovanteReferencia() : limpar(request.comprovanteReferencia());
        String notaFiscal = request.notaFiscalReferencia() == null
                ? payout.getNotaFiscalReferencia() : limpar(request.notaFiscalReferencia());
        atualizarStatus(payout, request.status(), metodo, comprovante, notaFiscal);
        return paraResposta(payoutRepository.save(payout));
    }

    @Transactional
    public void excluir(Long id) {
        Payout payout = obter(id);
        if (payout.getStatus() != PayoutStatus.PENDENTE) {
            throw new ConflictException("Somente repasses PENDENTE podem ser excluidos.");
        }
        payoutRepository.delete(payout);
    }

    private void validarElegibilidade(Contato contato, Produto produto) {
        if (produto.getStatus() != ProdutoStatus.VENDIDO) {
            throw new BusinessRuleException("O produto precisa estar com status VENDIDO.");
        }
        if (produto.getPercentualConsignante().signum() <= 0
                || produto.getContato() == null) {
            throw new BusinessRuleException("O produto precisa ser consignado a um fornecedor.");
        }
        if (!contato.isFornecedor() || !produto.getContato().getId().equals(contato.getId())) {
            throw new BusinessRuleException(
                    "O repasse deve pertencer ao fornecedor vinculado ao produto.");
        }
    }

    private void validarTransicao(PayoutStatus atual, PayoutStatus proximo) {
        if (atual != proximo && !TRANSICOES.get(atual).contains(proximo)) {
            throw new BusinessRuleException(
                    "Transicao de status invalida: " + atual + " para " + proximo + ".");
        }
    }

    private void atualizarStatus(Payout payout, PayoutStatus novoStatus, String metodo,
                                 String comprovante, String notaFiscal) {
        validarTransicao(payout.getStatus(), novoStatus);
        if (novoStatus == PayoutStatus.PAGO && (metodo == null || comprovante == null)) {
            throw new BusinessRuleException(
                    "Para marcar o repasse como PAGO, informe metodo e referencia do comprovante.");
        }
        boolean mudouStatus = payout.getStatus() != novoStatus;
        payout.atualizarPagamento(novoStatus, metodo, comprovante, notaFiscal);
        if (mudouStatus && novoStatus == PayoutStatus.PAGO) {
            payout.marcarPago(Instant.now());
        }
        if (mudouStatus && novoStatus == PayoutStatus.CONFIRMADO) {
            payout.marcarConfirmadoPeloFornecedor(Instant.now());
        }
    }

    private Payout obter(Long id) {
        return payoutRepository.findById(id)
                .orElseThrow(() -> new ResourceNotFoundException("Payout", id));
    }

    private Contato obterContato(Long id) {
        return contatoRepository.findById(id)
                .orElseThrow(() -> new ResourceNotFoundException("Contato", id));
    }

    private Produto obterProduto(Long id) {
        return produtoRepository.findById(id)
                .orElseThrow(() -> new ResourceNotFoundException("Produto", id));
    }

    private PayoutResponse paraResposta(Payout payout) {
        return new PayoutResponse(payout.getId(), payout.getContato().getId(),
                payout.getProduto().getId(), payout.getPrecoBaseNaVenda(),
                payout.getPercentualConsignanteNaVenda(), payout.getValor(), payout.getStatus(),
                payout.getMetodoPagamento(), payout.getComprovanteReferencia(),
                payout.getNotaFiscalReferencia(), payout.getPagoEm(),
                payout.getConfirmadoPeloDonoEm(), payout.getConfirmadoPeloFornecedorEm(),
                payout.getCriadoEm(), payout.getAtualizadoEm());
    }

    private static String limpar(String value) {
        return value == null || value.isBlank() ? null : value.trim();
    }
}
