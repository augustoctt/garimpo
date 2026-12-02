package br.com.garimpo;

import static org.hamcrest.Matchers.is;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.delete;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.patch;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.put;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.jsonPath;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

import br.com.garimpo.dto.ContatoRequest;
import br.com.garimpo.dto.PayoutRequest;
import br.com.garimpo.dto.PayoutStatusRequest;
import br.com.garimpo.dto.ProdutoRequest;
import br.com.garimpo.entity.PayoutStatus;
import br.com.garimpo.entity.ProdutoStatus;
import com.fasterxml.jackson.databind.JsonNode;
import com.fasterxml.jackson.databind.ObjectMapper;
import java.math.BigDecimal;
import java.time.LocalDate;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.http.MediaType;
import org.springframework.test.web.servlet.MockMvc;
import org.springframework.test.web.servlet.MvcResult;
import org.springframework.transaction.annotation.Transactional;

@SpringBootTest
@AutoConfigureMockMvc
@Transactional
class GarimpoApiIntegrationTest {

    @Autowired
    private MockMvc mockMvc;

    @Autowired
    private ObjectMapper objectMapper;

    @Test
    void contatoCrudExigeAoMenosUmPapel() throws Exception {
        ContatoRequest invalid = new ContatoRequest(
                "Contato sem papel", "contato@example.com", null,
                false, false, false, null);
        mockMvc.perform(post("/api/contatos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(invalid)))
                .andExpect(status().isBadRequest());

        ContatoRequest request = contato("Ana", true, false);
        MvcResult created = mockMvc.perform(post("/api/contatos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(request)))
                .andExpect(status().isCreated())
                .andExpect(jsonPath("$.newsletterOptIn", is(true)))
                .andReturn();
        long id = idFrom(created);

        mockMvc.perform(get("/api/contatos/{id}", id))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.nome", is("Ana")));

        mockMvc.perform(post("/api/contatos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(new ContatoRequest(
                                "Outro contato", "ANA@example.com", null,
                                true, false, false, null))))
                .andExpect(status().isConflict());

        mockMvc.perform(put("/api/contatos/{id}", id)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(contato("Ana Atualizada", true, true))))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.comprador", is(true)));

        mockMvc.perform(delete("/api/contatos/{id}", id))
                .andExpect(status().isNoContent());
    }

    @Test
    void produtoCrudGeraCodigoEValidaDivisaoDePercentuais() throws Exception {
        ProdutoRequest invalid = produto(null, ProdutoStatus.DISPONIVEL,
                new BigDecimal("60.00"), new BigDecimal("30.00"));
        mockMvc.perform(post("/api/produtos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(invalid)))
                .andExpect(status().isBadRequest());

        ProdutoRequest request = produto(null, ProdutoStatus.DISPONIVEL,
                new BigDecimal("100.00"), new BigDecimal("0.00"));
        MvcResult created = mockMvc.perform(post("/api/produtos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(request)))
                .andExpect(status().isCreated())
                .andExpect(jsonPath("$.codigo", is("101.001")))
                .andReturn();
        long id = idFrom(created);

        mockMvc.perform(get("/api/produtos").param("status", "DISPONIVEL"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$[0].id", is((int) id)));

        mockMvc.perform(get("/api/produtos/busca").param("nome", "VINTAGE"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$[0].id", is((int) id)));

        mockMvc.perform(put("/api/produtos/{id}", id)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(
                                produto(null, ProdutoStatus.RESERVADO,
                                        new BigDecimal("100.00"), new BigDecimal("0.00")))))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.status", is("RESERVADO")));

        mockMvc.perform(delete("/api/produtos/{id}", id))
                .andExpect(status().isNoContent());
    }

    @Test
    void payoutCalculaSnapshotValidaPagamentoEProtegeHistorico() throws Exception {
        ContatoRequest contatoRequest = contato("Fornecedor", true, false);
        long contatoId = idFrom(mockMvc.perform(post("/api/contatos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(contatoRequest)))
                .andExpect(status().isCreated()).andReturn());

        ProdutoRequest produtoRequest = produto(contatoId, ProdutoStatus.VENDIDO,
                new BigDecimal("30.00"), new BigDecimal("70.00"));
        long produtoId = idFrom(mockMvc.perform(post("/api/produtos")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(produtoRequest)))
                .andExpect(status().isCreated()).andReturn());

        PayoutRequest createRequest = new PayoutRequest(
                contatoId, produtoId, PayoutStatus.PENDENTE, null, null, null);
        MvcResult created = mockMvc.perform(post("/api/payouts")
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(createRequest)))
                .andExpect(status().isCreated())
                .andExpect(jsonPath("$.valor", is(56.0)))
                .andExpect(jsonPath("$.percentualConsignanteNaVenda", is(70.0)))
                .andReturn();
        long payoutId = idFrom(created);

        mockMvc.perform(get("/api/produtos/{id}/payouts", produtoId))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$[0].id", is((int) payoutId)));
        mockMvc.perform(get("/api/contatos/{id}/payouts", contatoId))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$[0].produtoId", is((int) produtoId)));

        PayoutRequest incompletePayment = new PayoutRequest(
                contatoId, produtoId, PayoutStatus.INICIADO, null, null, null);
        mockMvc.perform(put("/api/payouts/{id}", payoutId)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(incompletePayment)))
                .andExpect(status().isOk());

        PayoutRequest paidWithoutReceipt = new PayoutRequest(
                contatoId, produtoId, PayoutStatus.PAGO, "PIX", null, null);
        mockMvc.perform(put("/api/payouts/{id}", payoutId)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(paidWithoutReceipt)))
                .andExpect(status().isBadRequest());

        PayoutRequest paid = new PayoutRequest(
                contatoId, produtoId, PayoutStatus.PAGO, "PIX", "recibo-001", null);
        mockMvc.perform(put("/api/payouts/{id}", payoutId)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(paid)))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.status", is("PAGO")))
                .andExpect(jsonPath("$.pagoEm").exists());

        mockMvc.perform(patch("/api/payouts/{id}/status", payoutId)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content(objectMapper.writeValueAsBytes(
                                new PayoutStatusRequest(PayoutStatus.CONFIRMADO,
                                        null, null, null))))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.status", is("CONFIRMADO")))
                .andExpect(jsonPath("$.metodoPagamento", is("PIX")))
                .andExpect(jsonPath("$.confirmadoPeloFornecedorEm").exists());

        mockMvc.perform(delete("/api/produtos/{id}", produtoId))
                .andExpect(status().isConflict());
        mockMvc.perform(delete("/api/contatos/{id}", contatoId))
                .andExpect(status().isConflict());
        mockMvc.perform(delete("/api/payouts/{id}", payoutId))
                .andExpect(status().isConflict());
    }

    private long idFrom(MvcResult result) throws Exception {
        JsonNode json = objectMapper.readTree(result.getResponse().getContentAsByteArray());
        return json.get("id").asLong();
    }

    private ContatoRequest contato(String nome, boolean fornecedor, boolean comprador) {
        return new ContatoRequest(nome, "ana@example.com", null, fornecedor, comprador,
                true, null);
    }

    private ProdutoRequest produto(Long contatoId, ProdutoStatus status,
                                   BigDecimal percentualLoja, BigDecimal percentualConsignante) {
        return new ProdutoRequest("Camisa vintage", "Roupas", "101", "M", "Excelente",
                new BigDecimal("80.00"), LocalDate.of(2026, 12, 1), "Consignação", null,
                percentualLoja, percentualConsignante, contatoId, status, null);
    }
}
