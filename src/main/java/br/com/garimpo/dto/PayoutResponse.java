package br.com.garimpo.dto;

import br.com.garimpo.entity.PayoutStatus;
import java.math.BigDecimal;
import java.time.Instant;

public record PayoutResponse(
        Long id,
        Long contatoId,
        Long produtoId,
        BigDecimal precoBaseNaVenda,
        BigDecimal percentualConsignanteNaVenda,
        BigDecimal valor,
        PayoutStatus status,
        String metodoPagamento,
        String comprovanteReferencia,
        String notaFiscalReferencia,
        Instant pagoEm,
        Instant confirmadoPeloDonoEm,
        Instant confirmadoPeloFornecedorEm,
        Instant criadoEm,
        Instant atualizadoEm
) {
}
