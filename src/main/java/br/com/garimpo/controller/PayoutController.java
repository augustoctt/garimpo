package br.com.garimpo.controller;

import br.com.garimpo.dto.PayoutRequest;
import br.com.garimpo.dto.PayoutResponse;
import br.com.garimpo.dto.PayoutStatusRequest;
import br.com.garimpo.service.PayoutService;
import jakarta.validation.Valid;
import java.net.URI;
import java.util.List;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.DeleteMapping;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PatchMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.PutMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

@RestController
@RequestMapping("/api/payouts")
public class PayoutController {

    private final PayoutService payoutService;

    public PayoutController(PayoutService payoutService) {
        this.payoutService = payoutService;
    }

    @GetMapping
    public List<PayoutResponse> listar() {
        return payoutService.listar();
    }

    @GetMapping("/{id}")
    public PayoutResponse buscar(@PathVariable Long id) {
        return payoutService.buscar(id);
    }

    @PostMapping
    public ResponseEntity<PayoutResponse> criar(@Valid @RequestBody PayoutRequest request) {
        PayoutResponse response = payoutService.criar(request);
        return ResponseEntity.created(URI.create("/api/payouts/" + response.id())).body(response);
    }

    @PutMapping("/{id}")
    public PayoutResponse atualizar(
            @PathVariable Long id, @Valid @RequestBody PayoutRequest request) {
        return payoutService.atualizar(id, request);
    }

    @PatchMapping("/{id}/status")
    public PayoutResponse atualizarStatus(
            @PathVariable Long id, @Valid @RequestBody PayoutStatusRequest request) {
        return payoutService.atualizarStatus(id, request);
    }

    @DeleteMapping("/{id}")
    public ResponseEntity<Void> excluir(@PathVariable Long id) {
        payoutService.excluir(id);
        return ResponseEntity.noContent().build();
    }
}
