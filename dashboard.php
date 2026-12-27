<?php
session_start();
require __DIR__ . '/config.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (($_POST['action'] ?? '') === 'create') {
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            flash('Dê um nome para sua lista.', 'error');
        } else {
            $statement = db()->prepare('INSERT INTO lists(user_id, name) VALUES (?, ?)');
            $statement->execute([$user['id'], $name]);

            header('Location: lista.php?id=' . db()->lastInsertId());
            exit;
        }
    }
}

$statement = db()->prepare(
    'SELECT l.*, COUNT(i.id) AS item_count,
        COALESCE(SUM(i.quantity), 0) AS product_count,
        COALESCE(SUM(i.quantity * i.unit_price), 0) AS total
     FROM lists l
     LEFT JOIN items i ON i.list_id = l.id
     WHERE l.user_id = ?
     GROUP BY l.id
     ORDER BY l.updated_at DESC'
);
$statement->execute([$user['id']]);
$lists = $statement->fetchAll();
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Minhas listas — MeuCarrinho</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="app-page">
    <header class="topbar"><a class="brand" href="dashboard.php"><span class="brand-mark">m</span> MeuCarrinho</a>
        <nav class="top-actions"><span class="user-greeting">Olá,
                <?=h($user['name'])?></span><?php if($user['is_admin']):?><a class="nav-link"
                href="admin.php">Administração</a><?php endif?><a class="nav-link" href="logout.php">Sair
                <span>↗</span></a><span class="avatar"><?=h(mb_strtoupper(mb_substr($user['name'],0,1)))?></span></nav>
    </header>
    <main class="page-wrap">
        <section class="welcome-row">
            <div><span class="eyebrow">SEU CANTINHO DE ORGANIZAÇÃO</span>
                <h1>Olá, <?=h(explode(' ',$user['name'])[0])?> <span class="wave">✳</span></h1>
                <p>O que vamos colocar na lista hoje?</p>
            </div><button class="button button-primary" data-open="new-list">＋ Nova lista</button>
        </section><?php if($notice):?><div class="alert alert-<?=h($notice[1])?>"><?=h($notice[0])?></div><?php endif?>
        <section class="section-heading">
            <div>
                <h2>Minhas listas</h2>
                <p><?=count($lists)?> <?=count($lists)===1?'lista salva':'listas salvas'?> para suas compras</p>
            </div>
        </section><?php if(!$lists):?><section class="empty-state">
            <div class="empty-icon">☷</div>
            <h3>Sua primeira lista começa aqui</h3>
            <p>Crie uma lista para organizar os produtos e acompanhar seus gastos.</p><button
                class="button button-primary" data-open="new-list">Criar primeira lista <span>→</span></button>
        </section><?php else:?><section class="list-grid"><?php foreach($lists as $list):?><a class="list-card"
                href="lista.php?id=<?=(int)$list['id']?>">
                <div class="list-card-top"><span class="list-icon">☷</span><span
                        class="status status-<?=h($list['status'])?>"><i></i><?= $list['status']==='finished'?'Finalizada':'Pendente'?></span>
                </div>
                <h3><?=h($list['name'])?></h3>
                <p><?= (int)$list['item_count']?> <?= (int)$list['item_count']===1?'produto':'produtos'?> na lista</p>
                <div class="list-card-bottom"><span>Total estimado</span><strong>R$
                        <?=number_format((float)$list['total'],2,',','.')?></strong></div><span
                    class="card-arrow">↗</span>
            </a><?php endforeach?></section><?php endif?><footer class="page-footer">Um passo de cada vez, uma compra
            mais tranquila.</footer>
    </main>
    <dialog id="new-list" class="modal">
        <form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden"
                name="action" value="create"><button type="button" class="modal-close" data-close
                aria-label="Fechar">×</button><span class="eyebrow">VAMOS COMEÇAR</span>
            <h2>Nova lista</h2>
            <p>Escolha um nome para encontrar sua lista depois.</p><label>Nome da lista<input name="name"
                    maxlength="120" placeholder="Ex.: Compras da semana" required autofocus></label>
            <div class="modal-actions"><button type="button" class="button button-quiet"
                    data-close>Cancelar</button><button class="button button-primary">Criar lista
                    <span>→</span></button></div>
        </form>
    </dialog>
    <script src="assets/app.js"></script>
</body>

</html>