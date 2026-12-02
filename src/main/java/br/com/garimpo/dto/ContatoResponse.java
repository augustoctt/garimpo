package br.com.garimpo.dto;

import java.time.Instant;

public record ContatoResponse(
        Long id,
        String nome,
        String email,
        String telefone,
        boolean fornecedor,
        boolean comprador,
        boolean newsletterOptIn,
        String observacoes,
        Instant criadoEm,
        Instant atualizadoEm
) {
}
