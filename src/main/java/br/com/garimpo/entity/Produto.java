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
import jakarta.persistence.OneToMany;
import java.util.ArrayList;
import java.util.List;
import java.math.BigDecimal;
import java.time.Instant;
import java.time.LocalDate;

@Entity
@Table(name = "produtos",
        uniqueConstraints = @UniqueConstraint(name = "uk_produtos_codigo", columnNames = "codigo"),
        indexes = {
                @Index(name = "idx_produtos_status", columnList = "status"),
                @Index(name = "idx_produtos_data_entrada", columnList = "data_entrada"),
                @Index(name = "idx_produtos_contato", columnList = "contato_id")
        })
public class Produto {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @Column(nullable = false, length = 20)
    private String codigo;

    @Column(nullable = false, length = 120)
    private String nome;

    @Column(nullable = false, length = 80)
    private String categoria;

    @Column(nullable = false, length = 80)
    private String subcategoria;

    @Column(length = 30)
    private String tamanho;

    @Column(length = 40)
    private String estadoConservacao;

    @Column(nullable = false, precision = 10, scale = 2)
    private BigDecimal preco;

    @Column(name = "data_entrada", nullable = false)
    private LocalDate dataEntrada;

    @Column(length = 120)
    private String origem;

    @Column(length = 255)
    private String imagemUrl;

    @Column(nullable = false, precision = 5, scale = 2)
    private BigDecimal percentualLoja;

    @Column(nullable = false, precision = 5, scale = 2)
    private BigDecimal percentualConsignante;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "contato_id")
    private Contato contato;

    @OneToMany(mappedBy = "produto", fetch = FetchType.LAZY)
    private List<Payout> payouts = new ArrayList<>();

    @Enumerated(EnumType.STRING)
    @Column(nullable = false, length = 20)
    private ProdutoStatus status;

    @Column(length = 1000)
    private String observacoes;

    @Column(nullable = false, updatable = false)
    private Instant criadoEm;

    @Column(nullable = false)
    private Instant atualizadoEm;

    protected Produto() {
    }

    public Produto(String codigo, String nome, String categoria, String subcategoria, String tamanho,
                   String estadoConservacao, BigDecimal preco, LocalDate dataEntrada, String origem,
                   String imagemUrl, BigDecimal percentualLoja, BigDecimal percentualConsignante,
                   Contato contato, ProdutoStatus status, String observacoes) {
        this.codigo = codigo;
        atualizar(nome, categoria, subcategoria, tamanho, estadoConservacao, preco, dataEntrada,
                origem, imagemUrl, percentualLoja, percentualConsignante, contato, status, observacoes);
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
    public String getCodigo() { return codigo; }
    public String getNome() { return nome; }
    public String getCategoria() { return categoria; }
    public String getSubcategoria() { return subcategoria; }
    public String getTamanho() { return tamanho; }
    public String getEstadoConservacao() { return estadoConservacao; }
    public BigDecimal getPreco() { return preco; }
    public LocalDate getDataEntrada() { return dataEntrada; }
    public String getOrigem() { return origem; }
    public String getImagemUrl() { return imagemUrl; }
    public BigDecimal getPercentualLoja() { return percentualLoja; }
    public BigDecimal getPercentualConsignante() { return percentualConsignante; }
    public Contato getContato() { return contato; }
    public ProdutoStatus getStatus() { return status; }
    public String getObservacoes() { return observacoes; }
    public Instant getCriadoEm() { return criadoEm; }
    public Instant getAtualizadoEm() { return atualizadoEm; }

    public void atualizar(String nome, String categoria, String subcategoria, String tamanho,
                          String estadoConservacao, BigDecimal preco, LocalDate dataEntrada,
                          String origem, String imagemUrl, BigDecimal percentualLoja,
                          BigDecimal percentualConsignante, Contato contato, ProdutoStatus status,
                          String observacoes) {
        this.nome = nome;
        this.categoria = categoria;
        this.subcategoria = subcategoria;
        this.tamanho = tamanho;
        this.estadoConservacao = estadoConservacao;
        this.preco = preco;
        this.dataEntrada = dataEntrada;
        this.origem = origem;
        this.imagemUrl = imagemUrl;
        this.percentualLoja = percentualLoja;
        this.percentualConsignante = percentualConsignante;
        this.contato = contato;
        this.status = status;
        this.observacoes = observacoes;
    }
}
