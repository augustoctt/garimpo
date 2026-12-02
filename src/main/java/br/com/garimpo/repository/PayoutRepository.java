package br.com.garimpo.repository;

import br.com.garimpo.entity.Payout;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;

public interface PayoutRepository extends JpaRepository<Payout, Long> {
    boolean existsByProdutoId(Long produtoId);
    boolean existsByContatoId(Long contatoId);
    List<Payout> findByProdutoIdOrderByCriadoEmDescIdDesc(Long produtoId);
    List<Payout> findByContatoIdOrderByCriadoEmDescIdDesc(Long contatoId);
}
