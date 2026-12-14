<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['loja_admin_id'])) {
    header('Location: login.php');
    exit;
}

// Ações rápidas via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'alternar_loja') {
        $pdo->exec('UPDATE configuracoes_loja SET loja_aberta = IF(loja_aberta = 1, 0, 1) WHERE id = 1');
    } elseif ($acao === 'status_pedido') {
        $pedidoId = filter_input(INPUT_POST, 'pedido_id', FILTER_VALIDATE_INT);
        $novoStatus = $_POST['status'] ?? '';
        $validos = ['novo', 'preparo', 'saiu_entrega', 'concluido', 'cancelado'];
        if ($pedidoId && in_array($novoStatus, $validos, true)) {
            $pdo->prepare('UPDATE pedidos SET status = ? WHERE id = ?')->execute([$novoStatus, $pedidoId]);
        }
    } elseif ($acao === 'alternar_produto') {
        $prodId = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
        if ($prodId) {
            $pdo->prepare('UPDATE produtos SET disponivel = IF(disponivel = 1, 0, 1) WHERE id = ?')->execute([$prodId]);
        }
    } elseif ($acao === 'alternar_adicional') {
        $adicId = filter_input(INPUT_POST, 'adicional_id', FILTER_VALIDATE_INT);
        if ($adicId) {
            $pdo->prepare('UPDATE adicionais SET disponivel = IF(disponivel = 1, 0, 1) WHERE id = ?')->execute([$adicId]);
        }
    }

    header('Location: dashboard.php');
    exit;
}

$loja = $pdo->query('SELECT * FROM configuracoes_loja WHERE id = 1')->fetch();
$lojaAberta = (int) ($loja['loja_aberta'] ?? 0) === 1;

// Pedidos recentes (últimos 30)
$pedidos = $pdo->query('SELECT * FROM pedidos ORDER BY id DESC LIMIT 30')->fetchAll();

// Carrega itens e adicionais dos pedidos listados
$itensPorPedido = [];
if (!empty($pedidos)) {
    $ids = array_map(static fn($p) => (int) $p['id'], $pedidos);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmtIt = $pdo->prepare("SELECT * FROM pedido_itens WHERE pedido_id IN ({$placeholders}) ORDER BY id ASC");
    $stmtIt->execute($ids);
    $todosItens = $stmtIt->fetchAll();

    $itemIds = array_map(static fn($i) => (int) $i['id'], $todosItens);
    $adicsPorItem = [];
    if (!empty($itemIds)) {
        $phAd = implode(',', array_fill(0, count($itemIds), '?'));
        $stmtAd = $pdo->prepare("SELECT * FROM pedido_item_adicionais WHERE pedido_item_id IN ({$phAd})");
        $stmtAd->execute($itemIds);
        foreach ($stmtAd->fetchAll() as $ad) {
            $adicsPorItem[(int) $ad['pedido_item_id']][] = $ad;
        }
    }

    foreach ($todosItens as $it) {
        $it['adicionais'] = $adicsPorItem[(int) $it['id']] ?? [];
        $itensPorPedido[(int) $it['pedido_id']][] = $it;
    }
}

$produtos = $pdo->query('SELECT p.*, c.nome AS cat_nome FROM produtos p JOIN categorias c ON c.id = p.categoria_id ORDER BY c.ordem, p.nome')->fetchAll();
$adicionais = $pdo->query('SELECT a.*, c.nome AS cat_nome FROM adicionais a JOIN categorias c ON c.id = a.categoria_id ORDER BY c.ordem, a.nome')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel - <?= htmlspecialchars($loja['nome_loja'] ?? 'Cardápio') ?></title>
    <style>
        :root { --bg:#121214; --surface:#1e1e22; --primary:#f97316; --text:#f4f4f5; --muted:#a1a1aa; --border:#2e2e34; --ok:#16a34a; --danger:#dc2626; }
        * { box-sizing:border-box; margin:0; padding:0; font-family:system-ui, sans-serif; }
        body { background:var(--bg); color:var(--text); padding:1.25rem; }
        .wrap { max-width:1150px; margin:0 auto; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:1.25rem; margin-bottom:1.25rem; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; }
        @media (max-width:850px) { .grid-2 { grid-template-columns:1fr; } }
        .btn-sm { padding:0.4rem 0.7rem; border-radius:6px; border:none; font-weight:700; cursor:pointer; font-size:0.82rem; text-decoration:none; display:inline-block; }
        .ped-box { background:#141417; border:1px solid var(--border); border-radius:8px; padding:1rem; margin-bottom:0.85rem; }
        select { padding:0.35rem 0.5rem; border-radius:6px; background:#1e1e22; color:var(--text); border:1px solid var(--border); }
        table { width:100%; border-collapse:collapse; margin-top:0.5rem; }
        th, td { text-align:left; padding:0.55rem; border-bottom:1px solid var(--border); font-size:0.88rem; }
    </style>
</head>
<body>
<div class="wrap">
    <header style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 style="color:var(--primary);"><?= htmlspecialchars($loja['nome_loja'] ?? 'Painel da Loja') ?></h1>
            <p style="color:var(--muted); font-size:0.9rem;">Status atual: <strong style="color:<?= $lojaAberta ? '#86efac' : '#fca5a5' ?>;"><?= $lojaAberta ? 'LOJA ABERTA' : 'LOJA FECHADA' ?></strong></p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <form method="POST" style="margin:0;">
                <input type="hidden" name="acao" value="alternar_loja">
                <button type="submit" class="btn-sm" style="background:<?= $lojaAberta ? 'var(--danger)' : 'var(--ok)' ?>; color:#fff;">
                    <?= $lojaAberta ? 'Fechar Loja Agora' : 'Abrir Loja Agora' ?>
                </button>
            </form>
            <a href="../index.php" class="btn-sm" style="background:var(--surface); color:var(--text); border:1px solid var(--border);">Ver Cardápio</a>
            <a href="logout.php" class="btn-sm" style="background:var(--border); color:var(--text);">Sair</a>
            <a href="cardapio.php" class="btn-sm" style="background:var(--primary); color:#000;">Gerenciar Cardápio</a>
        </div>
    </header>

    <!-- FILA DE PEDIDOS -->
    <div class="card">
        <h2 style="margin-bottom:0.85rem; font-size:1.15rem;">Últimos Pedidos</h2>
        <?php if (empty($pedidos)): ?>
            <p style="color:var(--muted);">Nenhum pedido recebido ainda.</p>
        <?php else: ?>
            <?php foreach ($pedidos as $ped): ?>
                <div class="ped-box">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.5rem;">
                        <div>
                            <strong style="color:var(--primary);">#<?= (int) $ped['id'] ?> — <?= htmlspecialchars($ped['cliente_nome']) ?></strong>
                            <span style="color:var(--muted); font-size:0.85rem;">(<?= htmlspecialchars($ped['cliente_telefone']) ?>) • <?= date('d/m H:i', strtotime($ped['criado_em'])) ?></span>
                        </div>
                        <form method="POST" style="display:flex; gap:0.4rem; align-items:center; margin:0;">
                            <input type="hidden" name="acao" value="status_pedido">
                            <input type="hidden" name="pedido_id" value="<?= (int) $ped['id'] ?>">
                            <select name="status" onchange="this.form.submit()">
                                <?php foreach (['novo' => 'Novo', 'preparo' => 'Em Preparo', 'saiu_entrega' => 'Saiu p/ Entrega', 'concluido' => 'Concluído', 'cancelado' => 'Cancelado'] as $k => $rot): ?>
                                    <option value="<?= $k ?>" <?= $ped['status'] === $k ? 'selected' : '' ?>><?= $rot ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <div style="font-size:0.9rem; margin-bottom:0.5rem;">
                        <?php foreach ($itensPorPedido[(int) $ped['id']] ?? [] as $it): ?>
                            <div>• <strong><?= (int) $it['quantidade'] ?>x</strong> <?= htmlspecialchars($it['produto_nome']) ?> (R$ <?= number_format((float) $it['subtotal'], 2, ',', '.') ?>)</div>
                            <?php foreach ($it['adicionais'] as $ad): ?>
                                <div style="color:var(--muted); font-size:0.82rem; padding-left:1rem;">+ <?= htmlspecialchars($ad['adicional_nome']) ?></div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>

                    <div style="color:var(--muted); font-size:0.84rem;">
                        <?= $ped['tipo_entrega'] === 'entrega' ? 'Entrega: ' . htmlspecialchars((string) $ped['endereco']) . ' (' . htmlspecialchars((string) $ped['bairro_nome']) . ')' : 'Retirada no balcão' ?>
                        • Pagamento: <?= htmlspecialchars($ped['forma_pagamento']) ?>
                        <?= !empty($ped['observacoes']) ? ' • Obs: ' . htmlspecialchars((string) $ped['observacoes']) : '' ?>
                        • <strong style="color:#86efac;">Total: R$ <?= number_format((float) $ped['total'], 2, ',', '.') ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- PAUSAR PRODUTOS E ADICIONAIS -->
    <div class="grid-2">
        <div class="card">
            <h2 style="font-size:1.1rem; margin-bottom:0.5rem;">Produtos (Pausar / Ativar)</h2>
            <table>
                <tbody>
                    <?php foreach ($produtos as $p): $ativo = (int) $p['disponivel'] === 1; ?>
                        <tr>
                            <td><?= htmlspecialchars($p['nome']) ?><br><small style="color:var(--muted);"><?= htmlspecialchars($p['cat_nome']) ?> • R$ <?= number_format((float) $p['preco'], 2, ',', '.') ?></small></td>
                            <td style="text-align:right;">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="acao" value="alternar_produto">
                                    <input type="hidden" name="produto_id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn-sm" style="background:<?= $ativo ? 'var(--ok)' : 'var(--danger)' ?>; color:#fff;">
                                        <?= $ativo ? 'Disponível' : 'Pausado' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 style="font-size:1.1rem; margin-bottom:0.5rem;">Adicionais (Pausar / Ativar)</h2>
            <table>
                <tbody>
                    <?php foreach ($adicionais as $a): $ativo = (int) $a['disponivel'] === 1; ?>
                        <tr>
                            <td><?= htmlspecialchars($a['nome']) ?><br><small style="color:var(--muted);"><?= htmlspecialchars($a['cat_nome']) ?> • + R$ <?= number_format((float) $a['preco'], 2, ',', '.') ?></small></td>
                            <td style="text-align:right;">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="acao" value="alternar_adicional">
                                    <input type="hidden" name="adicional_id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="btn-sm" style="background:<?= $ativo ? 'var(--ok)' : 'var(--danger)' ?>; color:#fff;">
                                        <?= $ativo ? 'Disponível' : 'Pausado' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>