<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'register') {
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';

            if (
                $name === ''
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($password) < 8
            ) {
                throw new RuntimeException(
                    'Informe nome, e-mail válido e senha com pelo menos 8 caracteres.'
                );
            }

            $statement = db()->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
            );
            $statement->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)db()->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'is_admin' => 0,
            ];
            header('Location: dashboard.php');
            exit;
        }
        if ($action === 'login') {
            $statement = db()->prepare(
                'SELECT id, name, email, password_hash, is_admin
                 FROM users
                 WHERE email = ?'
            );
            $statement->execute([strtolower(trim($_POST['email'] ?? ''))]);
            $user = $statement->fetch();

            if (!$user || !password_verify($_POST['password'] ?? '', $user['password_hash'])) {
                throw new RuntimeException('E-mail ou senha incorretos.');
            }

            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            header('Location: dashboard.php');
            exit;
        }
    } catch (PDOException $exception) {
        $error = $exception->getCode() === '23000'
            ? 'Este e-mail já está cadastrado.'
            : 'Não foi possível concluir. Confira a conexão com o banco de dados.';
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}
if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>MeuCarrinho — suas compras organizadas</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="auth-page">
    <main class="auth-shell">
        <section class="brand-panel"><a class="brand" href="index.php"><span class="brand-mark">m</span> MeuCarrinho</a>
            <div class="brand-copy"><span class="eyebrow">MAIS PRATICIDADE NO DIA A DIA</span>
                <h1>Suas compras,<br><em>no seu ritmo.</em></h1>
                <p>Organize suas listas, acompanhe os gastos e deixe tudo pronto antes de sair.</p>
            </div>
            <div class="brand-foot"><span class="foot-dot"></span> Simples de organizar. Fácil de economizar.</div>
        </section>
        <section class="auth-content">
            <div class="auth-top"><span>Bem-vindo à sua organização</span><span class="mini-basket">✳</span></div>
            <div class="auth-card">
                <div class="mobile-brand"><span class="brand-mark">m</span> MeuCarrinho</div><span class="eyebrow">SEU
                    ESPAÇO DE COMPRAS</span>
                <h2>Que bom ter você<br>por aqui.</h2>
                <p class="auth-intro">Entre na sua conta ou crie uma para começar.</p>
                <?php if ($error): ?><div class="alert alert-error"><?=h($error)?></div><?php endif; ?>
                <div class="tabs"><button class="tab active" data-panel="login-panel"
                        type="button">Entrar</button><button class="tab" data-panel="register-panel" type="button">Criar
                        conta</button></div>
                <form id="login-panel" class="auth-form" method="post"><input type="hidden" name="csrf"
                        value="<?=h(csrf_token())?>"><input type="hidden" name="action"
                        value="login"><label>E-mail<input type="email" name="email" placeholder="voce@exemplo.com"
                            autocomplete="email" required></label><label>Senha<input type="password" name="password"
                            placeholder="Sua senha" autocomplete="current-password" required></label><button
                        class="button button-primary button-full" type="submit">Entrar na minha conta
                        <span>→</span></button></form>
                <form id="register-panel" class="auth-form hidden" method="post"><input type="hidden" name="csrf"
                        value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="register"><label>Seu
                        nome<input type="text" name="name" placeholder="Como podemos chamar você?" maxlength="100"
                            required></label><label>E-mail<input type="email" name="email"
                            placeholder="voce@exemplo.com" autocomplete="email" required></label><label>Senha<input
                            type="password" name="password" minlength="8" placeholder="Pelo menos 8 caracteres"
                            autocomplete="new-password" required></label><button
                        class="button button-primary button-full" type="submit">Criar minha conta
                        <span>→</span></button></form>
                <p class="auth-note">Ao continuar, você pode organizar suas listas de compras com tranquilidade.</p>
            </div>
            <footer class="auth-footer">© <?=date('Y')?> MeuCarrinho <span>Feito para facilitar sua rotina.</span>
            </footer>
        </section>
    </main>
    <script src="assets/app.js"></script>
</body>

</html>