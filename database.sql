CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL
);

CREATE TABLE configuracoes_loja (
    id TINYINT PRIMARY KEY DEFAULT 1,
    nome_loja VARCHAR(120) NOT NULL,
    whatsapp_loja VARCHAR(20) NOT NULL, -- Ex: 5535999998888
    loja_aberta TINYINT(1) DEFAULT 1,
    mensagem_fechada VARCHAR(200) DEFAULT 'Estamos fechados no momento. Voltamos em breve!'
);

CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    ordem INT DEFAULT 0,
    ativo TINYINT(1) DEFAULT 1
);

CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nome VARCHAR(120) NOT NULL,
    descricao VARCHAR(255) NULL,
    preco DECIMAL(10, 2) NOT NULL,
    disponivel TINYINT(1) DEFAULT 1, -- 1 = visível/disponível, 0 = pausado (sem estoque)
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

CREATE TABLE bairros_entrega (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    taxa DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) DEFAULT 1
);

CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_nome VARCHAR(120) NOT NULL,
    cliente_telefone VARCHAR(20) NOT NULL,
    tipo_entrega ENUM('entrega', 'retirada') NOT NULL DEFAULT 'entrega',
    bairro_nome VARCHAR(100) NULL,
    endereco VARCHAR(255) NULL,
    forma_pagamento VARCHAR(50) NOT NULL,
    troco_para DECIMAL(10, 2) NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    taxa_entrega DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10, 2) NOT NULL,
    observacoes VARCHAR(255) NULL,
    status ENUM('novo', 'preparo', 'saiu_entrega', 'concluido', 'cancelado') DEFAULT 'novo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE pedido_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    produto_id INT NOT NULL,
    produto_nome VARCHAR(120) NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Dados iniciais de demonstração (senha admin: password)
INSERT INTO usuarios (nome, email, senha_hash) VALUES
('Administrador', 'admin@loja.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO configuracoes_loja (id, nome_loja, whatsapp_loja, loja_aberta) VALUES
(1, 'Rota Burger & Açaí', '5535999998888', 1);

INSERT INTO categorias (nome, ordem) VALUES
('Lanches Artesanais', 1),
('Açaí no Copo', 2),
('Bebidas', 3);

INSERT INTO produtos (categoria_id, nome, descricao, preco, disponivel) VALUES
(1, 'X-Bacon Clássico', 'Pão brioche, blend 150g, queijo cheddar, bacon crocante e maionese da casa.', 28.00, 1),
(1, 'Duplo Smash', 'Dois blends 90g, dobro de cheddar e cebola caramelizada.', 34.00, 1),
(2, 'Açaí 500ml Completo', 'Açaí cremoso com leite condensado, leite em pó, paçoca e banana.', 22.00, 1),
(2, 'Açaí 300ml Tradicional', 'Açaí puro com granola e mel.', 16.00, 1),
(3, 'Coca-Cola Lata 350ml', 'Bem gelada.', 6.50, 1);

INSERT INTO bairros_entrega (nome, taxa) VALUES
('Centro', 5.00),
('Bairro Novo', 7.00),
('Zona Rural / Afastado', 12.00);

CREATE TABLE adicionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    disponivel TINYINT(1) DEFAULT 1,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

CREATE TABLE pedido_item_adicionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_item_id INT NOT NULL,
    adicional_id INT NOT NULL,
    adicional_nome VARCHAR(100) NOT NULL,
    preco_unitario DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (pedido_item_id) REFERENCES pedido_itens(id) ON DELETE CASCADE,
    FOREIGN KEY (adicional_id) REFERENCES adicionais(id)
);

-- Exemplos de adicionais (Categoria 1 = Lanches, Categoria 2 = Açaí)
INSERT INTO adicionais (categoria_id, nome, preco, disponivel) VALUES
(1, 'Bacon Extra', 5.00, 1),
(1, 'Cheddar Cremoso', 4.00, 1),
(1, 'Hambúrguer Extra 150g', 9.00, 1),
(2, 'Leite Ninho Extra', 3.50, 1),
(2, 'Nutella', 6.00, 1),
(2, 'Morango Picado', 4.00, 1);