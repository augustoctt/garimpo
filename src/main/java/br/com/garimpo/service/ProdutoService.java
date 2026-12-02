package br.com.garimpo.service;

import br.com.garimpo.dto.ProdutoRequest;
import br.com.garimpo.dto.ProdutoResponse;
import br.com.garimpo.entity.Contato;
import br.com.garimpo.entity.Produto;
import br.com.garimpo.entity.ProdutoStatus;
import br.com.garimpo.exception.BusinessRuleException;
import br.com.garimpo.exception.ConflictException;
import br.com.garimpo.exception.ResourceNotFoundException;
import br.com.garimpo.repository.ContatoRepository;
import br.com.garimpo.repository.PayoutRepository;
import br.com.garimpo.repository.ProdutoRepository;
import java.math.BigDecimal;
import java.util.List;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

@Service
public class ProdutoService {

    private static final BigDecimal CEM = new BigDecimal("100.00");

    private final ProdutoRepository produtoRepository;
    private final ContatoRepository contatoRepository;
    private final PayoutRepository payoutRepository;

    public ProdutoService(ProdutoRepository produtoRepository, ContatoRepository contatoRepository,
                          PayoutRepository payoutRepository) {
        this.produtoRepository = produtoRepository;
        this.contatoRepository = contatoRepository;
        this.payoutRepository = payoutRepository;
    }

    @Transactional(readOnly = true)
    public List<ProdutoResponse> listar(ProdutoStatus status) {
        List<Produto> produtos = status == null
                ? produtoRepository.findAllByOrderByDataEntradaDescIdDesc()
                : produtoRepository.findByStatusOrderByDataEntradaDescIdDesc(status);
        return produtos.stream().map(this::paraResposta).toList();
    }

    @Transactional(readOnly = true)
    public List<ProdutoResponse> buscarPorNome(String nome) {
        if (nome == null || nome.isBlank()) {
            throw new BusinessRuleException("Informe o nome ou parte do nome para buscar produtos.");
        }
        return produtoRepository.findByNomeContainingIgnoreCaseOrderByNomeAsc(nome.trim())
                .stream().map(this::paraResposta).toList();
    }

    @Transactional(readOnly = true)
    public ProdutoResponse buscar(Long id) {
        return paraResposta(obter(id));
    }

    @Transactional
    public ProdutoResponse criar(ProdutoRequest request) {
        validarDivisao(request);
        Contato contato = obterContato(request.contatoId());
        validarConsignacao(request, contato);

        String codigo = gerarCodigo(request.categoria(), request.subcategoria());
        Produto produto = new Produto(codigo, request.nome().trim(), request.categoria().trim(),
                request.subcategoria().trim(), limpar(request.tamanho()),
                limpar(request.estadoConservacao()), request.preco(), request.dataEntrada(),
                limpar(request.origem()), limpar(request.imagemUrl()), request.percentualLoja(),
                request.percentualConsignante(), contato, request.status(),
                limpar(request.observacoes()));
        return paraResposta(produtoRepository.save(produto));
    }

    @Transactional
    public ProdutoResponse atualizar(Long id, ProdutoRequest request) {
        validarDivisao(request);
        Produto produto = obter(id);
        Contato contato = obterContato(request.contatoId());
        validarConsignacao(request, contato);
        produto.atualizar(request.nome().trim(), request.categoria().trim(),
                request.subcategoria().trim(), limpar(request.tamanho()),
                limpar(request.estadoConservacao()), request.preco(), request.dataEntrada(),
                limpar(request.origem()), limpar(request.imagemUrl()), request.percentualLoja(),
                request.percentualConsignante(), contato, request.status(),
                limpar(request.observacoes()));
        return paraResposta(produtoRepository.save(produto));
    }

    @Transactional
    public void excluir(Long id) {
        Produto produto = obter(id);
        if (payoutRepository.existsByProdutoId(id)) {
            throw new ConflictException("O produto possui historico de repasse e nao pode ser excluido.");
        }
        produtoRepository.delete(produto);
    }

    @Transactional(readOnly = true)
    Produto obter(Long id) {
        return produtoRepository.findById(id)
                .orElseThrow(() -> new ResourceNotFoundException("Produto", id));
    }

    private Contato obterContato(Long contatoId) {
        if (contatoId == null) {
            return null;
        }
        return contatoRepository.findById(contatoId)
                .orElseThrow(() -> new ResourceNotFoundException("Contato", contatoId));
    }

    private void validarDivisao(ProdutoRequest request) {
        if (request.percentualLoja().add(request.percentualConsignante()).compareTo(CEM) != 0) {
            throw new BusinessRuleException("Os percentuais da loja e do consignante devem somar 100%.");
        }
    }

    private void validarConsignacao(ProdutoRequest request, Contato contato) {
        if (request.percentualConsignante().signum() > 0 && contato == null) {
            throw new BusinessRuleException(
                    "Informe um contato fornecedor para produtos com percentual de consignacao.");
        }
        if (contato != null && !contato.isFornecedor()) {
            throw new BusinessRuleException("O contato vinculado ao produto deve ser fornecedor.");
        }
        if (contato == null && request.percentualConsignante().signum() != 0) {
            throw new BusinessRuleException(
                    "Produto sem fornecedor deve ter 100% para a loja e 0% para o consignante.");
        }
    }

    private String gerarCodigo(String categoria, String subcategoria) {
        String prefixo = CatalogoProdutos.prefixo(categoria, subcategoria);
        String codigoCompleto = prefixo + ".";
        Produto ultimo = produtoRepository.findFirstByCodigoStartingWithOrderByIdDesc(codigoCompleto);
        int proximoNumero = ultimo == null ? 1 : sequencia(ultimo.getCodigo()) + 1;
        return codigoCompleto + String.format("%03d", proximoNumero);
    }

    private int sequencia(String codigo) {
        int separador = codigo.lastIndexOf('.');
        try {
            return Integer.parseInt(codigo.substring(separador + 1));
        } catch (NumberFormatException exception) {
            throw new BusinessRuleException("Nao foi possivel gerar o proximo codigo de produto.");
        }
    }

    private ProdutoResponse paraResposta(Produto produto) {
        return new ProdutoResponse(produto.getId(), produto.getCodigo(), produto.getNome(),
                produto.getCategoria(), produto.getSubcategoria(), produto.getTamanho(),
                produto.getEstadoConservacao(), produto.getPreco(), produto.getDataEntrada(),
                produto.getOrigem(), produto.getImagemUrl(), produto.getPercentualLoja(),
                produto.getPercentualConsignante(),
                produto.getContato() == null ? null : produto.getContato().getId(),
                produto.getStatus(), produto.getObservacoes(), produto.getCriadoEm(),
                produto.getAtualizadoEm());
    }

    private static String limpar(String value) {
        return value == null || value.isBlank() ? null : value.trim();
    }
}
