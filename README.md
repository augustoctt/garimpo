# Garimpo Brechó API

API REST para gerenciamento de produtos, contatos e repasses de consignação de um brechó, desenvolvida em Java 21, Spring Boot, Spring Web, Spring Data JPA, Hibernate, Validation e H2.

**Integrante:** Augusto Cesar Tartarotti Tomazini

## Executar

Requisitos: JDK 21 e Maven 3.9 ou superior. Confira que `JAVA_HOME`, `java` e `javac` apontam para o JDK 21. Na raiz do projeto:

```bash
mvn spring-boot:run
```

A API fica em `http://localhost:8080`. Para executar testes e empacotar:

```bash
mvn test
mvn package
```

O H2 em memória usa `jdbc:h2:mem:garimpo`, usuário `sa` e senha vazia. O console de inspeção está disponível em `http://localhost:8080/h2-console`. Os dados são apagados ao encerrar a aplicação.

## Recursos e endpoints

Todos os recursos recebem e retornam JSON. Os DTOs validam entradas; as respostas não expõem entidades JPA.

| Recurso | Rotas |
|---|---|
| Produtos | `GET /api/produtos`, `GET /api/produtos?status=DISPONIVEL`, `GET /api/produtos/busca?nome=camisa`, `GET /api/produtos/{id}`, `GET /api/produtos/{id}/payouts`, `POST /api/produtos`, `PUT /api/produtos/{id}`, `DELETE /api/produtos/{id}` |
| Contatos | `GET /api/contatos`, `GET /api/contatos/{id}`, `GET /api/contatos/{id}/payouts`, `POST /api/contatos`, `PUT /api/contatos/{id}`, `DELETE /api/contatos/{id}` |
| Repasses | `GET /api/payouts`, `GET /api/payouts/{id}`, `POST /api/payouts`, `PUT /api/payouts/{id}`, `PATCH /api/payouts/{id}/status`, `DELETE /api/payouts/{id}` |

Criações retornam `201 Created`, leituras e atualizações `200 OK`, exclusões `204 No Content`; erros de validação, regra de negócio, inexistência ou conflito retornam códigos apropriados e JSON padronizado.

## Regras de negócio

1. Contato precisa ter pelo menos um papel (fornecedor ou comprador); seu e-mail é obrigatório e único, e a inscrição na newsletter é desativada se não houver e-mail.
2. Preço não pode ser negativo; percentuais da loja e do consignante devem estar entre 0 e 100 e somar exatamente 100%.
3. Produto consignado requer contato fornecedor; o código de estoque é gerado automaticamente por categoria e subcategoria.
4. Repasse só pode ser criado para produto vendido e consignado ao fornecedor vinculado; cada produto pode ter no máximo um repasse.
5. Valor do repasse é calculado com `BigDecimal`, arredondamento `HALF_UP` em duas casas e snapshot do preço/percentual no momento da criação.
6. Mudanças de status seguem transições permitidas; marcar como `PAGO` exige método e referência do comprovante. Produtos ou contatos com repasses associados não podem ser apagados.

Erros usam JSON com `timestamp`, `status`, `error`, `message`, `path` e `validationErrors`. O console H2 e a API destinam-se a uso local/acadêmico; não os exponha publicamente sem implementar autenticação e autorização.
