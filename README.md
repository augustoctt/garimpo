# Garimpo Brechó

Sistema web de gerenciamento de estoque de brechó desenvolvido para o trabalho T2 com PHP puro, MySQL/TiDB, HTML5, CSS3, JavaScript e Bootstrap 5.

## Funcionalidades
- Cadastro, login, logout e recuperação de senha por token com expiração.
- Dashboard com indicadores do acervo e peças recentes.
- CRUD completo de peças, com filtros por status e categoria.
- Importação de estoque por CSV com modelo para download e validação transacional.
- Catálogo com 9 categorias iconizadas e código automático inspirado na classificação Dewey (`101.001` para camisas, `102.001` para calças, `201.001` para tênis etc.).
- Campo único de origem da peça e contatos recorrentes que podem fornecer, comprar ou fazer os dois.
- Relatório exportável em CSV com filtros de status e categoria.
- Newsletter semanal com peças novas, imagens, preços e envio para contatos inscritos.
- Configurações de SMTP, WhatsApp e Instagram por usuário; tokens e senhas ficam criptografados no banco.
- Sessões, CSRF, prepared statements, validação no cliente/servidor, escape contra XSS e `password_hash`.

## Instalação
1. Instale PHP 8.1+, MySQL 8+ ou TiDB Cloud Starter (compatibilidade MySQL) e a extensão `pdo_mysql` (`sudo apt install php8.5-mysql`).
2. Crie o banco e o usuário da aplicação. Em instalações Ubuntu com MySQL via Snap, use:
    `sudo mysql -u root -e "CREATE DATABASE IF NOT EXISTS agenda_viva CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'agenda_app'@'localhost' IDENTIFIED BY 'agenda_app_dev'; CREATE USER IF NOT EXISTS 'agenda_app'@'127.0.0.1' IDENTIFIED BY 'agenda_app_dev'; GRANT ALL PRIVILEGES ON agenda_viva.* TO 'agenda_app'@'localhost'; GRANT ALL PRIVILEGES ON agenda_viva.* TO 'agenda_app'@'127.0.0.1'; FLUSH PRIVILEGES;"`
3. Importe as tabelas: `cat database.sql | mysql -u agenda_app -p agenda_viva`, usando a senha definida no seu ambiente. O pipe é recomendado para clientes MySQL instalados via Snap.
4. As credenciais padrão ficam em `config/config.php`; elas também podem ser substituídas por `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASS`.
O envio da newsletter usa SMTP via PHPMailer. Cada usuário pode cadastrar seu endereço remetente e credenciais SMTP próprias; também pode optar pela configuração compartilhada `MAIL_FROM`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` e `SMTP_ENCRYPTION` (`tls` para a porta 587 ou `ssl` para a porta 465).
Em ambiente local, coloque essas variáveis no arquivo `.env` na raiz do projeto; ele é carregado automaticamente pela aplicação.
Em um banco já existente, execute uma vez `migration_user_integrations.sql` para habilitar configurações individuais e criptografia das credenciais. Para os campos anteriores, aplique as alterações documentadas em `migration_brecho.sql` conforme necessário.
Para habilitar o portal de consignados e o fluxo de pagamentos, execute também `migration_supplier_payout.sql`. Em **Contatos**, gere um link temporário para o fornecedor; em **Pagamentos**, registre o valor devido, método, comprovante e nota fiscal. O fornecedor confirma o recebimento pelo próprio portal.
5. Na pasta do projeto, execute `php -S localhost:8000`.
6. Acesse `http://localhost:8000`.

## Publicar pelo GitHub
O GitHub armazena o código, mas o GitHub Pages não executa PHP nem banco de dados. Para manter a aplicação no Render sem pagar pelo banco do Railway, use o **TiDB Cloud Starter no modo MySQL**, que oferece uma quota gratuita mensal sujeita a limites de armazenamento e uso. A aplicação conecta por PDO MySQL com TLS e validação do certificado.

1. Crie uma instância gratuita **MySQL-compatible TiDB Cloud Starter** em [TiDB Cloud](https://tidbcloud.com/). Não selecione o modo PostgreSQL.
2. Na instância, habilite o public endpoint e configure as regras de firewall para permitir todas as faixas de IP de saída listadas nas configurações do serviço Render. O TiDB exige TLS; não desative a validação do certificado.
3. No TiDB Cloud, abra **Connect** e copie host, porta, usuário com o prefixo da instância e senha. O Starter normalmente usa a porta `4000`; use os valores exatos exibidos pelo provedor.
4. No Render, abra o serviço web → **Environment** e configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` e `DB_SSL=true`. Gere `APP_ENCRYPTION_KEY` com `openssl rand -hex 32` e salve-a como secret no Render; não altere essa chave depois de guardar credenciais, pois elas não poderão mais ser descriptografadas. `DB_NAME` é o banco selecionado/criado no TiDB. Não publique credenciais no GitHub. `DB_SSL_CA` é opcional; por padrão o app usa o bundle de certificados do sistema. O Render fornece `RENDER_EXTERNAL_URL` automaticamente para links do portal; configure `APP_URL` somente se quiser usar outro domínio canônico.
5. Crie as tabelas no banco TiDB usando `database.sql`. Para um banco já existente, execute `migration_user_integrations.sql` e aplique as outras migrações necessárias (`migration_brecho.sql` e `migration_supplier_payout.sql`). A aplicação só inicializa quando o schema existe.
6. Salve as variáveis no Render e faça **Manual Deploy → Deploy latest commit**.

O arquivo `render.yaml` declara as variáveis e ativa TLS por padrão. Configure também `IG_APP_ID` e `IG_APP_SECRET` no Render para habilitar a autorização oficial do Instagram. Na primeira abertura de **Newsletter**, o usuário configura seu SMTP ou escolhe o padrão. Em **Automações**, cada usuário informa as credenciais do WhatsApp e conecta sua conta do Instagram. O TiDB Starter usa compatibilidade MySQL, portanto não é preciso migrar as consultas para PostgreSQL. Se a aplicação estiver hospedada no Railway, ela também reconhece `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` e `MYSQL_URL`.

Não publique `config/local.php`, `.env` ou senhas no GitHub. O arquivo `.env.example` contém somente os nomes das variáveis esperadas.

### Variáveis no serviço web do Railway
No serviço PHP, abra **Variables** e crie referências para o serviço MySQL. Se o serviço do banco se chama `MySQL`, use:
```text
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_NAME=${{MySQL.MYSQLDATABASE}}
DB_USER=${{MySQL.MYSQLUSER}}
DB_PASS=${{MySQL.MYSQLPASSWORD}}
```
Troque `MySQL` pelo nome exato do serviço do seu banco. Salve e faça **Redeploy**. Não use `localhost` como `DB_HOST` no serviço web: o banco está em outro container.

### Banco no Railway
No editor SQL do Railway, execute uma consulta por vez, nesta ordem:
1. `railway-01-users.sql`
2. `railway-02-contacts.sql`
3. `railway-03-products.sql`

Esses arquivos não contêm `CREATE DATABASE` nem `USE`, pois o Railway já seleciona o banco automaticamente. Execute cada arquivo separadamente, incluindo o `;` final. Não cole prompts do terminal, como `bash-5.1#`, junto com o SQL. `railway.sql` contém a versão completa para clientes que aceitam múltiplas consultas.

Se houver duas instâncias Snap (`mysql` e `mysql-strict`) usando as portas 3306/3307, mantenha apenas uma ativa para evitar conflito: `sudo snap stop mysql-strict`.

## Modelagem
```mermaid
erDiagram
    USERS ||--o{ PRODUCTS : gerencia
    USERS { int id PK string name string email string password }
    PRODUCTS { int id PK int user_id FK string name string category string size string condition_grade decimal price date entry_date enum status text notes }
```

## Decisões técnicas
A aplicação usa uma organização MVC simplificada: `config/` concentra infraestrutura, `includes/` regras compartilhadas, `partials/` apresentação reutilizável e as páginas PHP controlam cada caso de uso. O acesso a dados é feito exclusivamente por PDO com emulação de prepared statements desativada. Cada consulta de clientes filtra pelo `user_id`, garantindo que uma conta não veja dados de outra.

A recuperação de senha demonstra o fluxo em ambiente local exibindo o token na própria tela; em produção, esse token deve ser enviado por um serviço de e-mail e nunca exibido na resposta.

## Estrutura
- `database.sql`: criação do banco, tabelas, chaves e índices.
- `config/`: conexão e configurações.
- `includes/`: autenticação, sessão, CSRF e helpers.
- `assets/`: CSS e JavaScript.
- `login.php`, `register.php`, `forgot.php`, `reset.php`: autenticação.
- `dashboard.php`, `clients.php`, `report.php`: painel, estoque e relatórios.
- `migration_brecho.sql`: migração da tabela antiga para o estoque de peças.
- `migration_user_integrations.sql`: tabela de configurações SMTP e integrações individuais por usuário.
- `contacts.php`: cadastro de fornecedores e compradores recorrentes.
- `payouts.php`: valores de consignação, pagamento, comprovante e nota fiscal.
- `supplier_portal.php`: acompanhamento do fornecedor e confirmação de recebimento.

As automações oficiais de WhatsApp e Instagram ainda dependem da configuração de um aplicativo Meta, tokens, IDs e permissões de produção; o sistema não armazena essas credenciais nem faz chamadas externas por padrão.
O módulo de automações usa a fila criada por `migration_supplier_payout.sql` e pode ser executado com `php process_automation.php` ou por uma URL protegida (`process_automation.php?key=AUTOMATION_CRON_KEY`) em um agendador externo.
