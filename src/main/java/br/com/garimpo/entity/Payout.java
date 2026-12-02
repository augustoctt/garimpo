package br.com.garimpo.entity;

import jakarta.persistence.Column;
import jakarta.persistence.Entity;
import jakarta.persistence.EnumType;
import jakarta.persistence.Enumerated;
import jakarta.persistence.FetchType;
import jakarta.persistence.GeneratedValue;
import jakarta.persistence.GenerationType;
import jakarta.persistence.Id;
import jakarta.persistence.Index;
import jakarta.persistence.JoinColumn;
import jakarta.persistence.ManyToOne;
import jakarta.persistence.PrePersist;
import jakarta.persistence.PreUpdate;
import jakarta.persistence.Table;
import jakarta.persistence.UniqueConstraint;
import java.math.BigDecimal;
import java.time.Instant;

@Entity
@Table(name = "payouts",
        uniqueConstraints = @UniqueConstraint(name = "uk_payouts_produto", columnNames = "produto_id"),
        indexes = {
                @Index(name = "idx_payouts_status", columnList = "status"),
                @Index(name = "idx_payouts_contato", columnList = "contato_id")
        })
public class Payout {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @ManyToOne(fetch = FetchType.LAZY, optional = false)
    @JoinColumn(name = "contato_id", nullable = false)
    private Contato contato;

    @ManyToOne(fetch = FetchType.LAZY, optional = false)
    @JoinColumn(name = "produto_id", nullable = false)
    private Produto produto;

    @Column(nullable = false, precision = 10, scale = 2)
    private BigDecimal precoBaseNaVenda;

    @Column(nullable = false, precision = 5, scale = 2)
    private BigDecimal percentualConsignanteNaVenda;

    @Column(nullable = false, precision = 10, scale = 2)
    private BigDecimal valor;

    @Enumerated(EnumType.STRING)
    @Column(nullable = false, length = 20)
    private PayoutStatus status;

    @Column(length = 80)
    private String metodoPagamento;

    @Column(length = 255)
    private String comprovanteReferencia;

    @Column(length = 255)
    private String notaFiscalReferencia;

    private Instant pagoEm;
    private Instant confirmadoPeloDonoEm;
    private Instant confirmadoPeloFornecedorEm;

    @Column(nullable = false, updatable = false)
    private Instant criadoEm;

    @Column(nullable = false)
    private Instant atualizadoEm;

    protected Payout() {
    }

    public Payout(Contato contato, Produto produto, BigDecimal precoBaseNaVenda,
                  BigDecimal percentualConsignanteNaVenda, BigDecimal valor) {
        this.contato = contato;
        this.produto = produto;
        this.precoBaseNaVenda = precoBaseNaVenda;
        this.percentualConsignanteNaVenda = percentualConsignanteNaVenda;
        this.valor = valor;
        this.status = PayoutStatus.PENDENTE;
    }

    @PrePersist
    void aoCriar() {
        Instant agora = Instant.now();
        criadoEm = agora;
        atualizadoEm = agora;
    }

    @PreUpdate
    void aoAtualizar() {
        atualizadoEm = Instant.now();
    }

    public Long getId() { return id; }
    public Contato getContato() { return contato; }
    public Produto getProduto() { return produto; }
    public BigDecimal getPrecoBaseNaVenda() { return precoBaseNaVenda; }
    public BigDecimal getPercentualConsignanteNaVenda() { return percentualConsignanteNaVenda; }
    public BigDecimal getValor() { return valor; }
    public PayoutStatus getStatus() { return status; }
    public String getMetodoPagamento() { return metodoPagamento; }
    public String getComprovanteReferencia() { return comprovanteReferencia; }
    public String getNotaFiscalReferencia() { return notaFiscalReferencia; }
    public Instant getPagoEm() { return pagoEm; }
    public Instant getConfirmadoPeloDonoEm() { return confirmadoPeloDonoEm; }
    public Instant getConfirmadoPeloFornecedorEm() { return confirmadoPeloFornecedorEm; }
    public Instant getCriadoEm() { return criadoEm; }
    public Instant getAtualizadoEm() { return atualizadoEm; }

    public void atualizarPagamento(PayoutStatus status, String metodoPagamento,
                                   String comprovanteReferencia, String notaFiscalReferencia) {
        this.status = status;
        this.metodoPagamento = metodoPagamento;
        this.comprovanteReferencia = comprovanteReferencia;
        this.notaFiscalReferencia = notaFiscalReferencia;
    }

    public void marcarPago(Instant agora) {
        pagoEm = agora;
        confirmadoPeloDonoEm = agora;
    }

    public void marcarConfirmadoPeloFornecedor(Instant agora) {
        confirmadoPeloFornecedorEm = agora;
    }
}
