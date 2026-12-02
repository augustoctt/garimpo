package br.com.garimpo.dto;

import br.com.garimpo.entity.ProdutoStatus;
import jakarta.validation.constraints.DecimalMax;
import jakarta.validation.constraints.DecimalMin;
import jakarta.validation.constraints.Digits;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;
import java.math.BigDecimal;
import java.time.LocalDate;

public record ProdutoRequest(
        @NotBlank @Size(max = 120) String nome,
        @NotBlank @Size(max = 80) String categoria,
        @NotBlank @Size(max = 80) String subcategoria,
        @Size(max = 30) String tamanho,
        @Size(max = 40) String estadoConservacao,
        @NotNull @DecimalMin("0.00") @Digits(integer = 8, fraction = 2) BigDecimal preco,
        @NotNull LocalDate dataEntrada,
        @Size(max = 120) String origem,
        @Size(max = 255) String imagemUrl,
        @NotNull @DecimalMin("0.00") @DecimalMax("100.00")
        @Digits(integer = 3, fraction = 2) BigDecimal percentualLoja,
        @NotNull @DecimalMin("0.00") @DecimalMax("100.00")
        @Digits(integer = 3, fraction = 2) BigDecimal percentualConsignante,
        Long contatoId,
        @NotNull ProdutoStatus status,
        @Size(max = 1000) String observacoes
) {
}
