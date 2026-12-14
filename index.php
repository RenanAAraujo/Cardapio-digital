<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$loja = $pdo->query('SELECT * FROM configuracoes_loja WHERE id = 1')->fetch();
$categorias = $pdo->query('SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem ASC, nome ASC')->fetchAll();
$produtos = $pdo->query('SELECT * FROM produtos WHERE disponivel = 1 ORDER BY nome ASC')->fetchAll();
$bairros = $pdo->query('SELECT * FROM bairros_entrega WHERE ativo = 1 ORDER BY nome ASC')->fetchAll();
$adicionais = $pdo->query('SELECT * FROM adicionais WHERE disponivel = 1 ORDER BY nome ASC')->fetchAll();

$produtosPorCategoria = [];
foreach ($produtos as $p) {
    $produtosPorCategoria[(int) $p['categoria_id']][] = $p;
}

$adicionaisPorCategoria = [];
foreach ($adicionais as $ad) {
    $adicionaisPorCategoria[(int) $ad['categoria_id']][] = [
        'id'    => (int) $ad['id'],
        'nome'  => (string) $ad['nome'],
        'preco' => (float) $ad['preco'],
    ];
}

$lojaAberta = (int) ($loja['loja_aberta'] ?? 0) === 1;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($loja['nome_loja'] ?? 'Cardápio Digital') ?></title>
    <style>
        :root { --bg:#121214; --surface:#1e1e22; --primary:#f97316; --text:#f4f4f5; --muted:#a1a1aa; --border:#2e2e34; --ok:#16a34a; --danger:#dc2626; }
        * { box-sizing:border-box; margin:0; padding:0; font-family:system-ui, sans-serif; }
        body { background:var(--bg); color:var(--text); padding:1.25rem; }
        .layout { max-width:1100px; margin:0 auto; display:grid; grid-template-columns:1fr 360px; gap:1.5rem; align-items:start; }
        @media (max-width:860px) { .layout { grid-template-columns:1fr; } }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:1.25rem; margin-bottom:1rem; }
        .prod-item { display:flex; justify-content:space-between; align-items:center; gap:1rem; padding:0.9rem 0; border-bottom:1px solid var(--border); }
        .prod-item:last-child { border-bottom:none; }
        .btn { background:var(--primary); color:#000; border:none; padding:0.55rem 0.9rem; border-radius:6px; font-weight:700; cursor:pointer; }
        .btn-full { width:100%; padding:0.85rem; font-size:1rem; }
        input, select { width:100%; padding:0.65rem; border-radius:6px; border:1px solid var(--border); background:#141417; color:var(--text); margin-bottom:0.75rem; }
        label { display:block; font-size:0.85rem; color:var(--muted); margin-bottom:0.25rem; }
        .badge { display:inline-block; padding:0.25rem 0.6rem; border-radius:999px; font-size:0.8rem; font-weight:700; }
        .aberta { background:rgba(22,163,74,.2); color:#86efac; }
        .fechada { background:rgba(220,38,38,.2); color:#fca5a5; }
    </style>
</head>
<body>
<div style="max-width:1100px; margin:0 auto 1.25rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
    <div>
        <h1 style="color:var(--primary);"><?= htmlspecialchars($loja['nome_loja'] ?? 'Cardápio Digital') ?></h1>
        <span class="badge <?= $lojaAberta ? 'aberta' : 'fechada' ?>">
            <?= $lojaAberta ? 'Aberto para pedidos' : htmlspecialchars($loja['mensagem_fechada'] ?? 'Fechado') ?>
        </span>
    </div>
    <a href="admin/login.php" style="color:var(--muted); font-size:0.85rem; text-decoration:none;">Painel da Loja</a>
</div>

<div class="layout">
    <!-- CARDÁPIO -->
    <div>
        <?php foreach ($categorias as $cat):
            $itensCat = $produtosPorCategoria[(int) $cat['id']] ?? [];
            if (empty($itensCat)) continue;
        ?>
            <div class="card">
                <h2 style="margin-bottom:0.5rem; font-size:1.15rem; color:var(--primary);"><?= htmlspecialchars($cat['nome']) ?></h2>
                <?php foreach ($itensCat as $p): ?>
                    <div class="prod-item">
                        <div>
                            <strong><?= htmlspecialchars($p['nome']) ?></strong>
                            <?php if (!empty($p['descricao'])): ?>
                                <p style="color:var(--muted); font-size:0.85rem; margin-top:0.2rem;"><?= htmlspecialchars($p['descricao']) ?></p>
                            <?php endif; ?>
                            <div style="margin-top:0.35rem; font-weight:700; color:#86efac;">
                                R$ <?= number_format((float) $p['preco'], 2, ',', '.') ?>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="btn"
                            <?= !$lojaAberta ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : '' ?>
                            onclick='abrirEscolha(<?= (int) $p["id"] ?>, <?= (int) $p["categoria_id"] ?>, <?= json_encode($p["nome"]) ?>, <?= (float) $p["preco"] ?>)'
                        >
                            + Adicionar
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- CARRINHO E CHECKOUT -->
    <div class="card" style="position:sticky; top:1rem;">
        <h2 style="margin-bottom:0.75rem; font-size:1.15rem;">Seu Pedido</h2>
        <div id="listaCarrinho" style="color:var(--muted); font-size:0.9rem; margin-bottom:1rem;">
            Seu carrinho está vazio.
        </div>

        <form id="formPedido">
            <label>Seu Nome</label>
            <input type="text" id="cliente_nome" required placeholder="Ex: Carlos Eduardo">

            <label>Seu WhatsApp (com DDD)</label>
            <input type="tel" id="cliente_telefone" required placeholder="Ex: 35999998888">

            <label>Tipo de Pedido</label>
            <select id="tipo_entrega">
                <option value="entrega">Entrega (Delivery)</option>
                <option value="retirada">Retirar no Balcão</option>
            </select>

            <div id="blocoEntrega">
                <label>Bairro</label>
                <select id="bairro_id">
                    <option value="0" data-taxa="0">Selecione o bairro...</option>
                    <?php foreach ($bairros as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" data-taxa="<?= (float) $b['taxa'] ?>">
                            <?= htmlspecialchars($b['nome']) ?> (+ R$ <?= number_format((float) $b['taxa'], 2, ',', '.') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Endereço Completo (Rua, nº e referência)</label>
                <input type="text" id="endereco" placeholder="Ex: Rua Principal, 120 - Casa">
            </div>

            <label>Forma de Pagamento</label>
            <select id="forma_pagamento">
                <option value="Pix">Pix</option>
                <option value="Cartão na Entrega">Cartão na Entrega</option>
                <option value="Dinheiro">Dinheiro</option>
            </select>

            <label>Observações (opcional)</label>
            <input type="text" id="observacoes" placeholder="Ex: Sem cebola, caprichar no molho">

            <div id="resumoTotais" style="border-top:1px solid var(--border); padding-top:0.75rem; margin-bottom:1rem; font-size:0.95rem;">
                Subtotal: R$ 0,00<br>
                Entrega: R$ 0,00<br>
                <strong style="font-size:1.1rem; color:var(--primary);">Total: R$ 0,00</strong>
            </div>

            <button type="submit" class="btn btn-full" <?= !$lojaAberta ? 'disabled style="opacity:0.4;"' : '' ?>>
                Enviar Pedido no WhatsApp
            </button>
        </form>
    </div>
</div>

<!-- MODAL DE ADICIONAIS -->
<div id="modalAdicionais" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); align-items:center; justify-content:center; padding:1rem; z-index:50;">
    <div class="card" style="width:100%; max-width:420px; margin:0;">
        <h3 id="modalTitulo" style="color:var(--primary); margin-bottom:0.25rem;"></h3>
        <p style="color:var(--muted); font-size:0.85rem; margin-bottom:1rem;">Escolha os adicionais desejados (opcional):</p>
        <div id="modalListaAdicionais" style="margin-bottom:1rem;"></div>
        <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn" style="flex:1;" onclick="confirmarModal()">Adicionar ao Pedido</button>
            <button type="button" class="btn" style="background:var(--border); color:var(--text);" onclick="fecharModal()">Cancelar</button>
        </div>
    </div>
</div>

<script>
const adicionaisPorCategoria = <?= json_encode($adicionaisPorCategoria) ?>;
const carrinho = new Map();
let itemTemp = null;

const listaEl = document.getElementById('listaCarrinho');
const resumoEl = document.getElementById('resumoTotais');
const tipoEntregaEl = document.getElementById('tipo_entrega');
const blocoEntregaEl = document.getElementById('blocoEntrega');
const bairroEl = document.getElementById('bairro_id');
const modalEl = document.getElementById('modalAdicionais');

const fmt = v => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

function abrirEscolha(id, categoriaId, nome, preco) {
    const listaAdic = adicionaisPorCategoria[categoriaId] || [];
    if (listaAdic.length === 0) {
        adicionarAoCarrinho(id, nome, preco, []);
        return;
    }

    itemTemp = { id, nome, preco };
    document.getElementById('modalTitulo').textContent = `${nome} (${fmt(preco)})`;
    document.getElementById('modalListaAdicionais').innerHTML = listaAdic.map(ad => `
        <label style="display:flex; justify-content:space-between; align-items:center; padding:0.45rem 0; border-bottom:1px solid var(--border); color:var(--text); cursor:pointer;">
            <span style="display:flex; align-items:center; gap:0.5rem;">
                <input type="checkbox" class="chk-adic" value="${ad.id}" data-nome="${ad.nome}" data-preco="${ad.preco}" style="width:auto; margin:0;">
                ${ad.nome}
            </span>
            <strong style="color:#86efac;">+ ${fmt(ad.preco)}</strong>
        </label>
    `).join('');

    modalEl.style.display = 'flex';
}

function fecharModal() {
    modalEl.style.display = 'none';
    itemTemp = null;
}

function confirmarModal() {
    if (!itemTemp) return;
    const marcados = [...document.querySelectorAll('.chk-adic:checked')].map(el => ({
        id: parseInt(el.value, 10),
        nome: el.dataset.nome,
        preco: parseFloat(el.dataset.preco)
    }));
    adicionarAoCarrinho(itemTemp.id, itemTemp.nome, itemTemp.preco, marcados);
    fecharModal();
}

function adicionarAoCarrinho(id, nome, precoBase, adicionais) {
    const idsOrdenados = adicionais.map(a => a.id).sort((a, b) => a - b);
    const chave = `${id}|${idsOrdenados.join(',')}`;
    const somaAdic = adicionais.reduce((acc, a) => acc + a.preco, 0);
    const precoUnitario = precoBase + somaAdic;

    const atual = carrinho.get(chave) || {
        chave,
        id,
        nome,
        preco: precoUnitario,
        adicionais,
        quantidade: 0
    };
    atual.quantidade++;
    carrinho.set(chave, atual);
    renderizar();
}

function alterarQtd(chave, delta) {
    const item = carrinho.get(chave);
    if (!item) return;
    item.quantidade += delta;
    if (item.quantidade <= 0) carrinho.delete(chave);
    renderizar();
}

function renderizar() {
    if (carrinho.size === 0) {
        listaEl.innerHTML = 'Seu carrinho está vazio.';
    } else {
        listaEl.innerHTML = [...carrinho.values()].map(it => {
            const extras = it.adicionais.length > 0
                ? `<div style="font-size:0.78rem; color:var(--muted);">+ ${it.adicionais.map(a => a.nome).join(', ')}</div>`
                : '';
            return `
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.6rem; gap:0.5rem;">
                    <div><strong>${it.quantidade}x</strong> ${it.nome}${extras}</div>
                    <div style="display:flex; gap:0.3rem; align-items:center; white-space:nowrap;">
                        <span>${fmt(it.preco * it.quantidade)}</span>
                        <button type="button" onclick='alterarQtd(${JSON.stringify(it.chave)}, -1)' style="padding:0.15rem 0.45rem; cursor:pointer;">-</button>
                        <button type="button" onclick='alterarQtd(${JSON.stringify(it.chave)}, 1)' style="padding:0.15rem 0.45rem; cursor:pointer;">+</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    let subtotal = 0;
    carrinho.forEach(it => subtotal += it.preco * it.quantidade);
    const optBairro = bairroEl.options[bairroEl.selectedIndex];
    const taxa = tipoEntregaEl.value === 'entrega' ? parseFloat(optBairro?.dataset.taxa || '0') : 0;

    resumoEl.innerHTML = `
        Subtotal: ${fmt(subtotal)}<br>
        Entrega: ${fmt(taxa)}<br>
        <strong style="font-size:1.1rem; color:var(--primary);">Total: ${fmt(subtotal + taxa)}</strong>
    `;
}

tipoEntregaEl.addEventListener('change', () => {
    blocoEntregaEl.style.display = tipoEntregaEl.value === 'entrega' ? 'block' : 'none';
    renderizar();
});
bairroEl.addEventListener('change', renderizar);

document.getElementById('formPedido').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (carrinho.size === 0) {
        alert('Adicione pelo menos um item ao carrinho.');
        return;
    }

    const dados = {
        cliente_nome: document.getElementById('cliente_nome').value,
        cliente_telefone: document.getElementById('cliente_telefone').value,
        tipo_entrega: tipoEntregaEl.value,
        bairro_id: parseInt(bairroEl.value, 10),
        endereco: document.getElementById('endereco').value,
        forma_pagamento: document.getElementById('forma_pagamento').value,
        observacoes: document.getElementById('observacoes').value,
        itens: [...carrinho.values()].map(i => ({
            id: i.id,
            quantidade: i.quantidade,
            adicionais: i.adicionais.map(a => a.id)
        }))
    };

    const res = await fetch('api/criar-pedido.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dados)
    });
    const json = await res.json();

    if (!json.sucesso) {
        alert(json.mensagem || 'Erro ao enviar pedido.');
        return;
    }

    carrinho.clear();
    renderizar();
    e.target.reset();
    blocoEntregaEl.style.display = 'block';
    window.open(json.url_whatsapp, '_blank');
});
</script>
</body>
</html>