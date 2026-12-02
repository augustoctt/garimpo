package br.com.garimpo.dto;

import jakarta.validation.constraints.Email;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;

public record ContatoRequest(
        @NotBlank @Size(max = 120) String nome,
        @NotBlank @Email @Size(max = 160) String email,
        @Size(max = 30) String telefone,
        @NotNull Boolean fornecedor,
        @NotNull Boolean comprador,
        @NotNull Boolean newsletterOptIn,
        @Size(max = 1000) String observacoes
) {
}
