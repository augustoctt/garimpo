package br.com.garimpo.entity;

import jakarta.persistence.Column;
import jakarta.persistence.Entity;
import jakarta.persistence.GeneratedValue;
import jakarta.persistence.GenerationType;
import jakarta.persistence.Id;
import jakarta.persistence.PrePersist;
import jakarta.persistence.PreUpdate;
import jakarta.persistence.Table;
import jakarta.persistence.Index;
import jakarta.persistence.OneToMany;
import java.time.Instant;
import java.util.ArrayList;
import java.util.List;

@Entity
@Table(name = "contatos", indexes = @Index(name = "idx_contatos_fornecedor_comprador",
        columnList = "fornecedor, comprador"))
public class Contato {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @Column(nullable = false, length = 120)
    private String nome;

    @Column(nullable = false, unique = true, length = 160)
    private String email;

    @Column(length = 30)
    private String telefone;

    @Column(nullable = false)
    private boolean fornecedor;

    @Column(nullable = false)
    private boolean comprador;

    @Column(nullable = false)
    private boolean newsletterOptIn;

    @OneToMany(mappedBy = "contato")
    private List<Payout> payouts = new ArrayList<>();

    @Column(length = 1000)
    private String observacoes;

    @Column(nullable = false, updatable = false)
    private Instant criadoEm;

    @Column(nullable = false)
    private Instant atualizadoEm;

    protected Contato() {
    }

    public Contato(String nome, String email, String telefone, boolean fornecedor,
                   boolean comprador, boolean newsletterOptIn, String observacoes) {
        this.nome = nome;
        this.email = email;
        this.telefone = telefone;
        this.fornecedor = fornecedor;
        this.comprador = comprador;
        this.newsletterOptIn = newsletterOptIn;
        this.observacoes = observacoes;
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
    public String getNome() { return nome; }
    public String getEmail() { return email; }
    public String getTelefone() { return telefone; }
    public boolean isFornecedor() { return fornecedor; }
    public boolean isComprador() { return comprador; }
    public boolean isNewsletterOptIn() { return newsletterOptIn; }
    public String getObservacoes() { return observacoes; }
    public Instant getCriadoEm() { return criadoEm; }
    public Instant getAtualizadoEm() { return atualizadoEm; }

    public void atualizar(String nome, String email, String telefone, boolean fornecedor,
                         boolean comprador, boolean newsletterOptIn, String observacoes) {
        this.nome = nome;
        this.email = email;
        this.telefone = telefone;
        this.fornecedor = fornecedor;
        this.comprador = comprador;
        this.newsletterOptIn = newsletterOptIn;
        this.observacoes = observacoes;
    }
}
