<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Dados inválidos.']);
    exit;
}

$loja =$pdo->query('SELECT * FROM configuracoes_loja WHERE id = 1')->fetch();
if (!$loja \vert{}\vert{} (int)$loja['loja_aberta'] !== 1) {
    http_response_code(403);
    echo json_encode(['sucesso' => false, 'mensagem' => $loja['mensagem_fechada'] ?? 'Loja fechada no momento.']);
    exit;
}

$clienteNome = trim((string) ($payload['cliente_nome'] ?? ''));
$clienteTel  = preg_replace('/\D+/', '', (string) ($payload['cliente_telefone'] ?? '')) ?? '';
$tipoEntrega = ($payload['tipo_entrega'] ?? 'entrega') === 'retirada' ? 'retirada' : 'entrega';
$bairroId    = (int) ($payload['bairro_id'] ?? 0);
$endereco    = trim((string) ($payload['endereco'] ?? ''));
$pagamento   = trim((string) ($payload['forma_pagamento'] ?? 'Pix'));
$trocoPara   = isset($payload['troco_para']) && $payload['troco_para'] !== '' ? (float)$payload['troco_para'] : null;
$obs         = trim((string) ($payload['observacoes'] ?? ''));
$itensReq    =$payload['itens'] ?? [];

if ($clienteNome === '' \vert{}\vert{} strlen($clienteTel) < 10 || empty($itensReq) \vert{}\vert{} !is_array($itensReq)) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha nome, WhatsApp e adicione ao menos 1 item.']);
    exit;
}

$taxaEntrega = 0.0;
$bairroNome = null;

if ($tipoEntrega === 'entrega') {
    if ($bairroId <= 0 \vert{}\vert{}$endereco === '') {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Selecione o bairro e informe o endereço de entrega.']);
        exit;
    }
    $stmtBairro =$pdo->prepare('SELECT nome, taxa FROM bairros_entrega WHERE id = ? AND ativo = 1');
    $stmtBairro->execute([$bairroId]);
    $bairro =$stmtBairro->fetch();
    if (!$bairro) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Bairro inválido.']);
        exit;
    }
    $bairroNome = (string)$bairro['nome'];
    $taxaEntrega = (float)$bairro['taxa'];
}

try {
    $pdo->beginTransaction();

    $itensValidados = [];$subtotalGeral = 0.0;

    $stmtProd =$pdo->prepare('SELECT id, categoria_id, nome, preco FROM produtos WHERE id = ? AND disponivel = 1');
    $stmtAdic =$pdo->prepare('SELECT id, nome, preco FROM adicionais WHERE id = ? AND categoria_id = ? AND disponivel = 1');

    foreach ($itensReq as $item) {$prodId = (int) ($item['id'] ?? 0);$qtd    = (int) ($item['quantidade'] ?? 0);$adicIds = is_array($item['adicionais'] ?? null) ? $item['adicionais'] : [];

        if ($prodId <= 0 || $qtd <= 0 \vert{}\vert{}$qtd > 50) {
            continue;
        }

        $stmtProd->execute([$prodId]);
        $prod =$stmtProd->fetch();
        if (!$prod) {
            throw new RuntimeException('Um dos itens do carrinho ficou indisponível. Atualize a página.');
        }

        $adicionaisValidados = [];$somaAdicionaisUnit = 0.0;

        foreach (array_unique(array_map('intval', $adicIds)) as$adicId) {
            if ($adicId <= 0) continue;
            $stmtAdic->execute([$adicId, (int)$prod['categoria_id']]);
            $adic =$stmtAdic->fetch();
            if (!$adic) {
                throw new RuntimeException('Um dos adicionais escolhidos não está disponível.');
            }
            $precoAdic = (float)$adic['preco'];
            $somaAdicionaisUnit = round($somaAdicionaisUnit + $precoAdic, 2);$adicionaisValidados[] = [
                'id'    => (int) $adic['id'],
                'nome'  => (string) $adic['nome'],
                'preco' => $precoAdic,
            ];
        }

        $precoUnitComAdic = round((float) $prod['preco'] +$somaAdicionaisUnit, 2);
        $subItem = round($precoUnitComAdic * $qtd, 2);$subtotalGeral = round($subtotalGeral +$subItem, 2);

        $itensValidados[] = [
            'id'         => (int) $prod['id'],
            'nome'       => (string) $prod['nome'],
            'qtd'        => $qtd,
            'unitario'   => $precoUnitComAdic,
            'subtotal'   => $subItem,
            'adicionais' => $adicionaisValidados,
        ];
    }

    if (empty($itensValidados)) {
        throw new RuntimeException('Carrinho vazio ou com itens inválidos.');
    }

    $totalGeral = round($subtotalGeral +$taxaEntrega, 2);

    $stmtPed =$pdo->prepare(
        'INSERT INTO pedidos (cliente_nome, cliente_telefone, tipo_entrega, bairro_nome, endereco, forma_pagamento, troco_para, subtotal, taxa_entrega, total, observacoes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtPed->execute([$clienteNome,
        $clienteTel,$tipoEntrega,
        $bairroNome,$tipoEntrega === 'entrega' ? $endereco : null,$pagamento,
        $trocoPara,$subtotalGeral,
        $taxaEntrega,$totalGeral,
        $obs !== '' ?$obs : null,
    ]);

    $pedidoId = (int)$pdo->lastInsertId();

    $stmtItem =$pdo->prepare(
        'INSERT INTO pedido_itens (pedido_id, produto_id, produto_nome, quantidade, preco_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmtItemAdic =$pdo->prepare(
        'INSERT INTO pedido_item_adicionais (pedido_item_id, adicional_id, adicional_nome, preco_unitario)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($itensValidados as $it) {$stmtItem->execute([$pedidoId,$it['id'], $it['nome'],$it['qtd'], $it['unitario'],$it['subtotal']]);
        $pedidoItemId = (int)$pdo->lastInsertId();

        foreach ($it['adicionais'] as $ad) {$stmtItemAdic->execute([$pedidoItemId,$ad['id'], $ad['nome'],$ad['preco']]);
        }
    }

    $pdo->commit();

    $linhas = [
        "*NOVO PEDIDO #{$pedidoId} — {$loja['nome_loja']}*",
        "Cliente: {$clienteNome}",
        "WhatsApp: {$clienteTel}",
        '',
        '*ITENS:*',
    ];
    foreach ($itensValidados as $it) {$linhas[] = "• {$it['qtd']}x {$it['nome']} — R$ " . number_format($it['subtotal'], 2, ',', '.');
        foreach ($it['adicionais'] as $ad) {$linhas[] = "   + {$ad['nome']} (R$ " . number_format($ad['preco'], 2, ',', '.') . ')'; } }$linhas[] = '';
    if ($tipoEntrega === 'entrega') {$linhas[] = "Entrega: {$endereco} ({$bairroNome})";
        $linhas[] = 'Taxa de entrega: R$ ' . number_format($taxaEntrega, 2, ',', '.'); } else {$linhas[] = 'Retirada no balcão';
    }
    $linhas[] = "Pagamento: {$pagamento}" . ($trocoPara ? ' (Troco para R$ ' . number_format($trocoPara, 2, ',', '.') . ')' : '');
    if ($obs !== '') {
        $linhas[] = "Obs: {$obs}";
    }
    $linhas[] = '*TOTAL: R$ ' . number_format($totalGeral, 2, ',', '.') . '*';

    $wppLoja = preg_replace('/\D+/', '', (string) $loja['whatsapp_loja']) ?? '';$urlWhatsapp = 'https://wa.me/' . $wppLoja . '?text=' . rawurlencode(implode("\n", $linhas));

    echo json_encode([
        'sucesso'      => true,
        'pedido_id'    => $pedidoId,
        'url_whatsapp' => $urlWhatsapp,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {$pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
}