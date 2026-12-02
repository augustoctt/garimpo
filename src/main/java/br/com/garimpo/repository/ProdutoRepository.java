package br.com.garimpo.repository;

import br.com.garimpo.entity.Produto;
import br.com.garimpo.entity.ProdutoStatus;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;

public interface ProdutoRepository extends JpaRepository<Produto, Long> {
    List<Produto> findAllByOrderByDataEntradaDescIdDesc();
    List<Produto> findByStatusOrderByDataEntradaDescIdDesc(ProdutoStatus status);
    List<Produto> findByNomeContainingIgnoreCaseOrderByNomeAsc(String nome);
    Produto findFirstByCodigoStartingWithOrderByIdDesc(String codigoPrefixo);
    boolean existsByContatoId(Long contatoId);
}
