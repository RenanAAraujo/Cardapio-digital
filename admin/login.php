<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['loja_admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($senha, $user['senha_hash'])) {
        $_SESSION['loja_admin_id'] = $user['id'];
        $_SESSION['loja_admin_nome'] = $user['nome'];
        header('Location: dashboard.php');
        exit;
    }
    $erro = 'E-mail ou senha inválidos.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Painel da Loja</title>
    <style>
        body { background:#121214; color:#f4f4f5; font-family:system-ui, sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:1rem; }
        .card { background:#1e1e22; border:1px solid #2e2e34; border-radius:10px; padding:1.5rem; width:100%; max-width:380px; }
        input { width:100%; padding:0.7rem; border-radius:6px; border:1px solid #2e2e34; background:#141417; color:#f4f4f5; margin:0.3rem 0 1rem; box-sizing:border-box; }
        button { width:100%; padding:0.8rem; border:none; border-radius:6px; background:#f97316; color:#000; font-weight:700; cursor:pointer; }
        .erro { background:rgba(220,38,38,.2); border:1px solid #dc2626; color:#fca5a5; padding:0.75rem; border-radius:6px; margin-bottom:1rem; }
    </style>
</head>
<body>
<div class="card">
    <h1 style="color:#f97316; font-size:1.4rem; margin-bottom:1rem;">Painel da Loja</h1>
    <?php if ($erro): ?><div class="erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
    <form method="POST">
        <label>E-mail</label>
        <input type="email" name="email" value="admin@loja.com" required>
        <label>Senha</label>
        <input type="password" name="senha" placeholder="Digite sua senha" required>
        <button type="submit">Entrar</button>
    </form>
    <p style="text-align:center; margin-top:1rem;"><a href="../index.php" style="color:#a1a1aa; font-size:0.85rem;">← Voltar ao cardápio</a></p>
</div>
</body>
</html>