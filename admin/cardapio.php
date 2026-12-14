<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['loja_admin_id'])) {
    header('Location: login.php');
    exit;
}

$mensagem = '';
$tipoAlerta = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // --- CADASTRAR / EDITAR PRODUTO ---
    if ($acao === 'salvar_produto') {
        $id          = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
        $nome        = trim($_POST['nome'] ?? '');
        $descricao   = trim($_POST['descricao'] ?? '');
        $precoRaw    = str_replace(',', '.', trim($_POST['preco'] ?? '0'));
        $preco       = is_numeric($precoRaw) ? (float) $precoRaw : -1;
        $disponivel  = isset($_POST['disponivel']) ? 1 : 0;

        if (!$categoriaId || $nome === '' || $preco < 0) {
            $mensagem = 'Preencha categoria, nome e um preço válido para o produto.';
            $tipoAlerta = 'erro';
        } else {
            $descSql = $descricao !== '' ? $descricao : null;
            if ($id) {
                $stmt = $pdo->prepare(
                    'UPDATE produtos SET categoria_id = ?, nome = ?, descricao = ?, preco = ?, disponivel = ? WHERE id = ?'
                );
                $stmt->execute([$categoriaId, $nome, $descSql, $preco, $disponivel, $id]);
                $mensagem = 'Produto atualizado com sucesso.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO produtos (categoria_id, nome, descricao, preco, disponivel) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$categoriaId, $nome, $descSql, $preco, $disponivel]);
                $mensagem = 'Novo produto adicionado ao cardápio.';
            }
        }
    }

    // --- CADASTRAR / EDITAR ADICIONAL ---
    if ($acao === 'salvar_adicional') {
        $id          = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
        $nome        = trim($_POST['nome'] ?? '');
        $precoRaw    = str_replace(',', '.', trim($_POST['preco'] ?? '0'));
        $preco       = is_numeric($precoRaw) ? (float) $precoRaw : -1;
        $disponivel  = isset($_POST['disponivel']) ? 1 : 0;

        if (!$categoriaId || $nome === '' || $preco < 0) {
            $mensagem = 'Preencha categoria, nome e preço válido para o adicional.';
            $tipoAlerta = 'erro';
        } else {
            if ($id) {
                $stmt = $pdo->prepare(
                    'UPDATE adicionais SET categoria_id = ?, nome = ?, preco = ?, disponivel = ? WHERE id = ?'
                );
                $stmt->execute([$categoriaId, $nome, $preco, $disponivel, $id]);
                $mensagem = 'Adicional atualizado com sucesso.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO adicionais (categoria_id, nome, preco, disponivel) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$categoriaId, $nome, $preco, $disponivel]);
                $mensagem = 'Novo adicional cadastrado com sucesso.';
            }
        }
    }

    // --- NOVA CATEGORIA ---
    if ($acao === 'salvar_categoria') {
        $nome  = trim($_POST['nome'] ?? '');
        $ordem = filter_input(INPUT_POST, 'ordem', FILTER_VALIDATE_INT) ?: 0;

        if ($nome === '') {
            $mensagem = 'Informe o nome da categoria.';
            $tipoAlerta = 'erro';
        } else {
            $stmt = $pdo->prepare('INSERT INTO categorias (nome, ordem, ativo) VALUES (?, ?, 1)');
            $stmt->execute([$nome, $ordem]);
            $mensagem = 'Categoria criada com sucesso.';
        }
    }
}

// Busca registros em edição
$prodEdicao = null;
if (isset($_GET['editar_produto'])) {
    $stmt = $pdo->prepare('SELECT * FROM produtos WHERE id = ?');
    $stmt->execute([(int) $_GET['editar_produto']]);
    $prodEdicao = $stmt->fetch() ?: null;
}

$adicEdicao = null;
if (isset($_GET['editar_adicional'])) {
    $stmt = $pdo->prepare('SELECT * FROM adicionais WHERE id = ?');
    $stmt->execute([(int) $_GET['editar_adicional']]);
    $adicEdicao = $stmt->fetch() ?: null;
}

$categorias = $pdo->query('SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem ASC, nome ASC')->fetchAll();
$produtos = $pdo->query(
    'SELECT p.*, c.nome AS cat_nome FROM produtos p JOIN categorias c ON c.id = p.categoria_id ORDER BY c.ordem, p.nome'
)->fetchAll();
$adicionais = $pdo->query(
    'SELECT a.*, c.nome AS cat_nome FROM adicionais a JOIN categorias c ON c.id = a.categoria_id ORDER BY c.ordem, a.nome'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Cardápio - Painel da Loja</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="wrap">
    <header style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 style="color:var(--primary);">Gerenciar Cardápio</h1>
            <p style="color:var(--muted); font-size:0.9rem;">Cadastre e edite produtos, adicionais e categorias</p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="dashboard.php" class="btn-sm" style="background:var(--surface); color:var(--text); border:1px solid var(--border);">Pedidos</a>
            <a href="cardapio.php" class="btn-sm" style="background:var(--primary); color:#000;">Cardápio</a>
            <a href="../index.php" class="btn-sm" style="background:var(--surface); color:var(--text); border:1px solid var(--border);">Ver Site</a>
            <a href="logout.php" class="btn-sm" style="background:var(--border); color:var(--text);">Sair</a>
        </div>
    </header>

    <?php if ($mensagem !== ''): ?>
        <div class="<?= $tipoAlerta === 'ok' ? 'card' : 'erro' ?>" style="<?= $tipoAlerta === 'ok' ? 'border-color:var(--ok); color:#86efac; background:rgba(22,163,74,.15); padding:0.75rem;' : '' ?>">
            <?= htmlspecialchars($mensagem) ?>
        </div>
    <?php endif; ?>

    <!-- PRODUTOS -->
    <div class="grid-2">
        <form method="POST" class="card">
            <input type="hidden" name="acao" value="salvar_produto">
            <input type="hidden" name="id" value="<?= $prodEdicao ? (int) $prodEdicao['id'] : '' ?>">

            <h2 style="font-size:1.15rem; margin-bottom:0.85rem; color:var(--primary);">
                <?= $prodEdicao ? 'Editar Produto #' . (int) $prodEdicao['id'] : 'Novo Produto' ?>
            </h2>

            <label>Categoria</label>
            <select name="categoria_id" required>
                <option value="">Selecione...</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($prodEdicao['categoria_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Nome do Produto</label>
            <input type="text" name="nome" placeholder="Ex: X-Tudo Especial" value="<?= htmlspecialchars($prodEdicao['nome'] ?? '') ?>" required>

            <label>Descrição / Ingredientes (opcional)</label>
            <input type="text" name="descricao" placeholder="Ex: Pão brioche, 2 carnes, ovo, bacon e salada" value="<?= htmlspecialchars($prodEdicao['descricao'] ?? '') ?>">

            <label>Preço (R$)</label>
            <input type="text" name="preco" placeholder="Ex: 32.00" value="<?= isset($prodEdicao['preco']) ? number_format((float) $prodEdicao['preco'], 2, '.', '') : '' ?>" required>

            <label style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1rem; color:var(--text);">
                <input type="checkbox" name="disponivel" value="1" style="width:auto; margin:0;" <?= (!isset($prodEdicao['disponivel']) || (int) $prodEdicao['disponivel'] === 1) ? 'checked' : '' ?>>
                Disponível no cardápio
            </label>

            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-full"><?= $prodEdicao ? 'Salvar Alterações' : 'Adicionar Produto' ?></button>
                <?php if ($prodEdicao): ?>
                    <a href="cardapio.php" class="btn-sm" style="background:var(--border); color:var(--text); display:flex; align-items:center;">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="card">
            <h2 style="font-size:1.15rem; margin-bottom:0.5rem;">Produtos Cadastrados</h2>
            <table>
                <tbody>
                    <?php foreach ($produtos as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nome']) ?></strong><br>
                                <small style="color:var(--muted);"><?= htmlspecialchars($p['cat_nome']) ?> • R$ <?= number_format((float) $p['preco'], 2, ',', '.') ?></small>
                            </td>
                            <td style="text-align:right;">
                                <a href="cardapio.php?editar_produto=<?= (int) $p['id'] ?>" class="btn-sm" style="background:var(--primary); color:#000;">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ADICIONAIS E CATEGORIAS -->
    <div class="grid-2">
        <form method="POST" class="card">
            <input type="hidden" name="acao" value="salvar_adicional">
            <input type="hidden" name="id" value="<?= $adicEdicao ? (int) $adicEdicao['id'] : '' ?>">

            <h2 style="font-size:1.15rem; margin-bottom:0.85rem; color:var(--primary);">
                <?= $adicEdicao ? 'Editar Adicional #' . (int) $adicEdicao['id'] : 'Novo Adicional' ?>
            </h2>

            <label>Categoria onde aparece</label>
            <select name="categoria_id" required>
                <option value="">Selecione...</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($adicEdicao['categoria_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Nome do Adicional</label>
            <input type="text" name="nome" placeholder="Ex: Borda de Catupiry" value="<?= htmlspecialchars($adicEdicao['nome'] ?? '') ?>" required>

            <label>Preço Extra (R$)</label>
            <input type="text" name="preco" placeholder="Ex: 5.00" value="<?= isset($adicEdicao['preco']) ? number_format((float) $adicEdicao['preco'], 2, '.', '') : '' ?>" required>

            <label style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1rem; color:var(--text);">
                <input type="checkbox" name="disponivel" value="1" style="width:auto; margin:0;" <?= (!isset($adicEdicao['disponivel']) || (int) $adicEdicao['disponivel'] === 1) ? 'checked' : '' ?>>
                Disponível para escolha
            </label>

            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-full"><?= $adicEdicao ? 'Salvar Alterações' : 'Adicionar Extra' ?></button>
                <?php if ($adicEdicao): ?>
                    <a href="cardapio.php" class="btn-sm" style="background:var(--border); color:var(--text); display:flex; align-items:center;">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <div>
            <div class="card">
                <h2 style="font-size:1.15rem; margin-bottom:0.5rem;">Adicionais Cadastrados</h2>
                <table>
                    <tbody>
                        <?php foreach ($adicionais as $a): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($a['nome']) ?></strong><br>
                                    <small style="color:var(--muted);"><?= htmlspecialchars($a['cat_nome']) ?> • + R$ <?= number_format((float) $a['preco'], 2, ',', '.') ?></small>
                                </td>
                                <td style="text-align:right;">
                                    <a href="cardapio.php?editar_adicional=<?= (int) $a['id'] ?>" class="btn-sm" style="background:var(--primary); color:#000;">Editar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <form method="POST" class="card">
                <input type="hidden" name="acao" value="salvar_categoria">
                <h2 style="font-size:1.15rem; margin-bottom:0.85rem; color:var(--primary);">Nova Categoria</h2>
                <label>Nome da Categoria</label>
                <input type="text" name="nome" placeholder="Ex: Porções, Pizzas, Sobremesas" required>
                <label>Ordem de Exibição (menor aparece primeiro)</label>
                <input type="number" name="ordem" value="10" min="0">
                <button type="submit" class="btn btn-full">Criar Categoria</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>