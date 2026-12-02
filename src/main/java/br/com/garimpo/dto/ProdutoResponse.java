package br.com.garimpo.dto;

import br.com.garimpo.entity.ProdutoStatus;
import java.math.BigDecimal;
import java.time.Instant;
import java.time.LocalDate;

public record ProdutoResponse(
        Long id,
        String codigo,
        String nome,
        String categoria,
        String subcategoria,
        String tamanho,
        String estadoConservacao,
        BigDecimal preco,
        LocalDate dataEntrada,
        String origem,
        String imagemUrl,
        BigDecimal percentualLoja,
        BigDecimal percentualConsignante,
        Long contatoId,
        ProdutoStatus status,
        String observacoes,
        Instant criadoEm,
        Instant atualizadoEm
) {
}
