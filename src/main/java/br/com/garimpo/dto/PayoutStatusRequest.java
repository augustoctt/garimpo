package br.com.garimpo.dto;

import br.com.garimpo.entity.PayoutStatus;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;

public record PayoutStatusRequest(
        @NotNull PayoutStatus status,
        @Size(max = 80) String metodoPagamento,
        @Size(max = 255) String comprovanteReferencia,
        @Size(max = 255) String notaFiscalReferencia
) {
}
