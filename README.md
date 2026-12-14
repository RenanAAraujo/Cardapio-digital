Cardápio Digital com Carrinho e Pedidos no WhatsApp

Sistema web completo de cardápio digital e gestão de pedidos voltado para lanchonetes, pizzarias, açaíterias e delivery local. Desenvolvido em PHP puro (PDO), MySQL, HTML5, CSS3 e JavaScript nativo, permite que clientes montem pedidos com adicionais e enviem tudo formatado diretamente para o WhatsApp da loja, enquanto o estabelecimento gerencia os pedidos e o estoque em tempo real pelo painel administrativo.

Funcionalidades

Área do Cliente (index.php)

Cardápio Responsivo por Categorias: exibição organizada de produtos disponíveis com descrição e preço.

Sistema de Adicionais (Modal): seleção de complementos vinculados à categoria do produto (ex.: bacon extra, cheddar, Nutella, morango), com soma automática ao valor do item.

Carrinho Inteligente: agrupa itens iguais (considerando a combinação de adicionais), permite ajustar quantidades e calcula subtotal, taxa de entrega por bairro e total em tempo real.

Entrega ou Retirada: opção de delivery (com seleção de bairro e taxa automática) ou retirada no balcão.

Envio Formatado para o WhatsApp: ao finalizar, o pedido é validado e gravado no banco de dados antes de abrir o WhatsApp com o resumo completo e estruturado para a loja.

Painel Administrativo (admin/)

Autenticação Segura (admin/login.php): acesso protegido por sessões PHP e senhas com hash bcrypt (password_hash / password_verify).

Gestão de Pedidos e Operação (admin/dashboard.php):

Botão de Abrir / Fechar Loja em 1 clique (bloqueia novos pedidos no cardápio público quando fechada).

Fila dos últimos pedidos com detalhamento de itens, adicionais, endereço, forma de pagamento e observações.

Atualização rápida de status (Novo, Em Preparo, Saiu p/ Entrega, Concluído, Cancelado).

Controle rápido para pausar ou ativar produtos e adicionais sem estoque.

Gerenciamento do Cardápio (admin/cardapio.php): cadastro e edição de produtos, adicionais e novas categorias diretamente pelo painel.

Tecnologias Utilizadas

Back-end: PHP 8+ (PDO, Prepared Statements, Transações SQL)

Banco de Dados: MySQL / MariaDB

Front-end: HTML5, CSS3 e JavaScript puro (Fetch API)

Estrutura de Pastas

cardapio-digital/
├── admin/
│   ├── cardapio.php        # Cadastro e edição de produtos, adicionais e categorias
│   ├── dashboard.php       # Fila de pedidos, abrir/fechar loja e pausar itens
│   ├── login.php           # Login administrativo
│   └── logout.php          # Encerramento de sessão
├── api/
│   └── criar-pedido.php    # Validação de preços no servidor, gravação e link WhatsApp
├── assets/
│   └── style.css           # Estilos globais (cardápio e painel)
├── config/
│   └── database.php        # Conexão PDO com o MySQL
├── database.sql            # Estrutura das tabelas e dados iniciais
└── index.php               # Cardápio público, modal de adicionais e carrinho


Pré-requisitos

PHP 8.0 ou superior (com extensão pdo_mysql habilitada)

MySQL 5.7+ ou MariaDB 10.4+

Servidor web (Apache/XAMPP, Laragon, Nginx ou hospedagem compartilhada)

Instalação e Configuração

Clone ou copie o projeto para a pasta do seu servidor web (ex.: htdocs/cardapio-digital).

Crie o banco de dados (ex.: cardapio_db) no MySQL/phpMyAdmin e importe o arquivo database.sql (incluindo as tabelas adicionais e pedido_item_adicionais).

Configure a conexão em config/database.php:

$host = '127.0.0.1';
$db   = 'cardapio_db';
$user = 'root';
$pass = '';


Dica: adicione config/database.php ao seu .gitignore para não expor senhas reais do servidor em repositórios públicos.

Configure o WhatsApp da loja: atualize a coluna whatsapp_loja na tabela configuracoes_loja com o número real no formato internacional (ex.: 5535999998888).

Acesse no navegador:

Cardápio Público: http://localhost/cardapio-digital/index.php

Painel Administrativo: http://localhost/cardapio-digital/admin/login.php

Credenciais Iniciais do Painel

E-mail: admin@loja.com

Senha: password

Importante: altere a senha padrão antes de colocar em produção gerando um novo hash com password_hash('SUA_SENHA', PASSWORD_DEFAULT) e atualizando a tabela usuarios.

Segurança e Boas Práticas Aplicadas

Validação de Preços no Back-end: o front-end envia apenas os IDs e quantidades; o cálculo final de produtos, adicionais e taxa de entrega é feito exclusivamente no servidor (api/criar-pedido.php).

Integridade de Dados: a criação do pedido, dos itens e dos adicionais ocorre dentro de uma transação SQL (beginTransaction / commit / rollBack).

Proteção contra SQL Injection: todas as queries com parâmetros externos utilizam prepared statements via PDO.

Senhas Seguras: armazenamento exclusivo com hash bcrypt.
