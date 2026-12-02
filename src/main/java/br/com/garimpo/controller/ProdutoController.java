package br.com.garimpo.controller;

import br.com.garimpo.dto.ProdutoRequest;
import br.com.garimpo.dto.ProdutoResponse;
import br.com.garimpo.dto.PayoutResponse;
import br.com.garimpo.entity.ProdutoStatus;
import br.com.garimpo.service.PayoutService;
import br.com.garimpo.service.ProdutoService;
import jakarta.validation.Valid;
import java.net.URI;
import java.util.List;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.DeleteMapping;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.PutMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;

@RestController
@RequestMapping("/api/produtos")
public class ProdutoController {

    private final ProdutoService produtoService;
    private final PayoutService payoutService;

    public ProdutoController(ProdutoService produtoService, PayoutService payoutService) {
        this.produtoService = produtoService;
        this.payoutService = payoutService;
    }

    @GetMapping
    public List<ProdutoResponse> listar(@RequestParam(required = false) ProdutoStatus status) {
        return produtoService.listar(status);
    }

    @GetMapping("/busca")
    public List<ProdutoResponse> buscarPorNome(@RequestParam String nome) {
        return produtoService.buscarPorNome(nome);
    }

    @GetMapping("/{id}")
    public ProdutoResponse buscar(@PathVariable Long id) {
        return produtoService.buscar(id);
    }

    @GetMapping("/{id}/payouts")
    public List<PayoutResponse> listarRepasses(@PathVariable Long id) {
        return payoutService.listarPorProduto(id);
    }

    @PostMapping
    public ResponseEntity<ProdutoResponse> criar(@Valid @RequestBody ProdutoRequest request) {
        ProdutoResponse response = produtoService.criar(request);
        return ResponseEntity.created(URI.create("/api/produtos/" + response.id())).body(response);
    }

    @PutMapping("/{id}")
    public ProdutoResponse atualizar(
            @PathVariable Long id, @Valid @RequestBody ProdutoRequest request) {
        return produtoService.atualizar(id, request);
    }

    @DeleteMapping("/{id}")
    public ResponseEntity<Void> excluir(@PathVariable Long id) {
        produtoService.excluir(id);
        return ResponseEntity.noContent().build();
    }
}
