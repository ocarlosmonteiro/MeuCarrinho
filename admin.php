<?php
session_start();
require __DIR__ . '/config.php';
require_login();

$user = current_user();
if (!$user['is_admin']) {
    http_response_code(403);
    exit('Acesso restrito a administradores.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'update') {
            $id = (int)$_POST['user_id'];
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Informe nome e e-mail válido.');
            }
            if ($id === $user['id'] && empty($_POST['is_admin'])) {
                throw new RuntimeException(
                    'Não é possível remover sua própria permissão de administrador.'
                );
            }

            $statement = db()->prepare(
                'UPDATE users SET name = ?, email = ?, is_admin = ? WHERE id = ?'
            );
            $statement->execute([
                $name,
                $email,
                isset($_POST['is_admin']) ? 1 : 0,
                $id,
            ]);

            if ($id === $user['id']) {
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
            }
            flash('Conta atualizada.');
        } elseif ($action === 'delete') {
            $id = (int)$_POST['user_id'];
            if ($id === $user['id']) {
                throw new RuntimeException('Não é possível excluir a própria conta.');
            }

            $statement = db()->prepare('DELETE FROM users WHERE id = ?');
            $statement->execute([$id]);
            flash('Conta e listas excluídas.');
        }
    } catch (PDOException $exception) {
        flash('Não foi possível salvar. Verifique se o e-mail já está em uso.', 'error');
    } catch (RuntimeException $exception) {
        flash($exception->getMessage(), 'error');
    }

    header('Location: admin.php');
    exit;
}

$users = db()->query(
    'SELECT id, name, email, is_admin, created_at
     FROM users
     ORDER BY created_at DESC'
)->fetchAll();
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Administração — MeuCarrinho</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="app-page">
    <header class="topbar"><a class="brand" href="dashboard.php"><span class="brand-mark">m</span> MeuCarrinho</a>
        <nav class="top-actions"><a class="nav-link" href="dashboard.php">← Minha área</a><a class="nav-link"
                href="logout.php">Sair <span>↗</span></a><span
                class="avatar"><?=h(mb_strtoupper(mb_substr($user['name'],0,1)))?></span></nav>
    </header>
    <main class="page-wrap"><a href="dashboard.php" class="back-link">← Voltar para minha área</a><?php if($notice):?>
        <div class="alert alert-<?=h($notice[1])?>"><?=h($notice[0])?></div><?php endif?><section class="welcome-row">
            <div><span class="eyebrow">PAINEL DE CONTROLE</span>
                <h1>Contas de usuários</h1>
                <p>Gerencie o acesso e as informações cadastradas.</p>
            </div><span class="admin-count"><?=count($users)?> contas</span>
        </section>
        <section class="editor-card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Perfil</th>
                            <th>Cadastro</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach($users as $u):?><tr>
                            <td class="product-name"><?=h($u['name'])?></td>
                            <td><?=h($u['email'])?></td>
                            <td><?=$u['is_admin']?'Administrador':'Usuário'?></td>
                            <td><?=date('d/m/Y',strtotime($u['created_at']))?></td>
                            <td class="row-actions"><button class="icon-button" aria-label="Editar conta" data-edit-user
                                    data-id="<?=(int)$u['id']?>" data-name="<?=h($u['name'])?>"
                                    data-email="<?=h($u['email'])?>"
                                    data-admin="<?=(int)$u['is_admin']?>">✎</button><?php if((int)$u['id']!==(int)$user['id']):?>
                                <form method="post" class="inline-form"
                                    data-confirm="Excluir esta conta e todas as listas dela?"><input type="hidden"
                                        name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action"
                                        value="delete"><input type="hidden" name="user_id"
                                        value="<?=(int)$u['id']?>"><button class="icon-button danger"
                                        aria-label="Excluir conta">×</button></form><?php endif?></td>
                        </tr><?php endforeach?></tbody>
                </table>
            </div>
        </section>
    </main>
    <dialog id="edit-user" class="modal">
        <form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden"
                name="action" value="update"><input type="hidden" name="user_id"><button type="button"
                class="modal-close" data-close>×</button><span class="eyebrow">GERENCIAR ACESSO</span>
            <h2>Editar conta</h2><label>Nome<input name="name" maxlength="100" required></label><label>E-mail<input
                    name="email" type="email" required></label><label class="check-label"><input type="checkbox"
                    name="is_admin" value="1"> Permissão de administrador</label>
            <div class="modal-actions"><button type="button" class="button button-quiet"
                    data-close>Cancelar</button><button class="button button-primary">Salvar alterações</button></div>
        </form>
    </dialog>
    <script src="assets/app.js"></script>
</body>

</html>