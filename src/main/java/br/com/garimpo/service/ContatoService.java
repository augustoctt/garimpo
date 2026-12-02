package br.com.garimpo.service;

import br.com.garimpo.dto.ContatoRequest;
import br.com.garimpo.dto.ContatoResponse;
import br.com.garimpo.entity.Contato;
import br.com.garimpo.exception.BusinessRuleException;
import br.com.garimpo.exception.ConflictException;
import br.com.garimpo.exception.ResourceNotFoundException;
import br.com.garimpo.repository.ContatoRepository;
import br.com.garimpo.repository.PayoutRepository;
import br.com.garimpo.repository.ProdutoRepository;
import java.util.List;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

@Service
public class ContatoService {

    private final ContatoRepository contatoRepository;
    private final ProdutoRepository produtoRepository;
    private final PayoutRepository payoutRepository;

    public ContatoService(ContatoRepository contatoRepository, ProdutoRepository produtoRepository,
                          PayoutRepository payoutRepository) {
        this.contatoRepository = contatoRepository;
        this.produtoRepository = produtoRepository;
        this.payoutRepository = payoutRepository;
    }

    @Transactional(readOnly = true)
    public List<ContatoResponse> listar() {
        return contatoRepository.findAll().stream().map(this::paraResposta).toList();
    }

    @Transactional(readOnly = true)
    public ContatoResponse buscar(Long id) {
        return paraResposta(obter(id));
    }

    @Transactional
    public ContatoResponse criar(ContatoRequest request) {
        validarPapel(request);
        validarEmailUnico(request.email(), null);
        Contato contato = new Contato(
                request.nome().trim(), normalizarEmail(request.email()), limpar(request.telefone()),
                request.fornecedor(), request.comprador(),
                request.newsletterOptIn() && temEmail(request.email()), limpar(request.observacoes()));
        return paraResposta(contatoRepository.save(contato));
    }

    @Transactional
    public ContatoResponse atualizar(Long id, ContatoRequest request) {
        validarPapel(request);
        Contato contato = obter(id);
        validarEmailUnico(request.email(), id);
        contato.atualizar(
                request.nome().trim(), normalizarEmail(request.email()), limpar(request.telefone()),
                request.fornecedor(), request.comprador(),
                request.newsletterOptIn() && temEmail(request.email()), limpar(request.observacoes()));
        return paraResposta(contatoRepository.save(contato));
    }

    @Transactional
    public void excluir(Long id) {
        Contato contato = obter(id);
        if (payoutRepository.existsByContatoId(id) || produtoRepository.existsByContatoId(id)) {
            throw new ConflictException(
                    "O contato esta vinculado a produtos ou repasses e nao pode ser excluido.");
        }
        contatoRepository.delete(contato);
    }

    @Transactional(readOnly = true)
    Contato obter(Long id) {
        return contatoRepository.findById(id)
                .orElseThrow(() -> new ResourceNotFoundException("Contato", id));
    }

    private void validarPapel(ContatoRequest request) {
        if (!request.fornecedor() && !request.comprador()) {
            throw new BusinessRuleException("O contato deve ser fornecedor, comprador ou ambos.");
        }
    }

    private void validarEmailUnico(String email, Long idIgnorado) {
        boolean duplicado = idIgnorado == null
                ? contatoRepository.existsByEmailIgnoreCase(email.trim())
                : contatoRepository.existsByEmailIgnoreCaseAndIdNot(email.trim(), idIgnorado);
        if (duplicado) {
            throw new ConflictException("Ja existe um contato cadastrado com este e-mail.");
        }
    }

    private ContatoResponse paraResposta(Contato contato) {
        return new ContatoResponse(contato.getId(), contato.getNome(), contato.getEmail(),
                contato.getTelefone(), contato.isFornecedor(), contato.isComprador(),
                contato.isNewsletterOptIn(), contato.getObservacoes(),
                contato.getCriadoEm(), contato.getAtualizadoEm());
    }

    private static String normalizarEmail(String email) {
        String normalizado = limpar(email);
        return normalizado == null ? null : normalizado.toLowerCase();
    }

    private static boolean temEmail(String email) {
        return email != null && !email.isBlank();
    }

    private static String limpar(String value) {
        return value == null || value.isBlank() ? null : value.trim();
    }
}
