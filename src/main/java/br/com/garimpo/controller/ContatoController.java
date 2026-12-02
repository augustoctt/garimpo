package br.com.garimpo.controller;

import br.com.garimpo.dto.ContatoRequest;
import br.com.garimpo.dto.ContatoResponse;
import br.com.garimpo.dto.PayoutResponse;
import br.com.garimpo.service.PayoutService;
import br.com.garimpo.service.ContatoService;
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
import org.springframework.web.bind.annotation.RestController;

@RestController
@RequestMapping("/api/contatos")
public class ContatoController {

    private final ContatoService contatoService;
    private final PayoutService payoutService;

    public ContatoController(ContatoService contatoService, PayoutService payoutService) {
        this.contatoService = contatoService;
        this.payoutService = payoutService;
    }

    @GetMapping
    public List<ContatoResponse> listar() {
        return contatoService.listar();
    }

    @GetMapping("/{id}")
    public ContatoResponse buscar(@PathVariable Long id) {
        return contatoService.buscar(id);
    }

    @GetMapping("/{id}/payouts")
    public List<PayoutResponse> listarRepasses(@PathVariable Long id) {
        return payoutService.listarPorContato(id);
    }

    @PostMapping
    public ResponseEntity<ContatoResponse> criar(@Valid @RequestBody ContatoRequest request) {
        ContatoResponse response = contatoService.criar(request);
        return ResponseEntity.created(URI.create("/api/contatos/" + response.id())).body(response);
    }

    @PutMapping("/{id}")
    public ContatoResponse atualizar(
            @PathVariable Long id, @Valid @RequestBody ContatoRequest request) {
        return contatoService.atualizar(id, request);
    }

    @DeleteMapping("/{id}")
    public ResponseEntity<Void> excluir(@PathVariable Long id) {
        contatoService.excluir(id);
        return ResponseEntity.noContent().build();
    }
}
