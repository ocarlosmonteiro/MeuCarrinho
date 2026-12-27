<?php
session_start();
require __DIR__ . '/config.php';
require_login();
$user = current_user();
$id = (int)($_GET['id'] ?? $_POST['list_id'] ?? 0);
$q = db()->prepare('SELECT * FROM lists WHERE id=? AND user_id=?');
$q->execute([$id, $user['id']]);
$list = $q->fetch();
if (!$list) { http_response_code(404); exit('Lista não encontrada.'); }
// Atualiza instalações antigas que ainda não possuem a coluna de orçamento.
if (!array_key_exists('budget', $list)) {
    db()->exec('ALTER TABLE lists ADD COLUMN budget DECIMAL(12,2) NULL DEFAULT NULL AFTER name');
    $q->execute([$id, $user['id']]);
    $list = $q->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete-list') {
        $q = db()->prepare('DELETE FROM lists WHERE id=? AND user_id=?');
        $q->execute([$id, $user['id']]);
        flash('Lista de compras excluída.');
        header('Location: dashboard.php'); exit;
    }
    if ($list['status'] === 'finished') {
        flash('A lista finalizada não pode ser alterada.', 'error');
        header('Location: lista.php?id=' . $id); exit;
    }
    if ($action === 'add' || $action === 'update') {
        $name = trim($_POST['item_name'] ?? '');
        $quantity = max(0, (float)str_replace(',', '.', $_POST['quantity'] ?? '0'));
        $price = max(0, (float)str_replace(',', '.', $_POST['unit_price'] ?? '0'));
        if ($name === '') { flash('O nome do produto é obrigatório.', 'error'); }
        elseif ($action === 'add') {
            $q = db()->prepare('INSERT INTO items(list_id,name,quantity,unit_price) VALUES (?,?,?,?)');
            $q->execute([$id, $name, $quantity, $price]); flash('Produto adicionado.');
        } else {
            $q = db()->prepare('UPDATE items SET name=?,quantity=?,unit_price=? WHERE id=? AND list_id=?');
            $q->execute([$name, $quantity, $price, (int)($_POST['item_id'] ?? 0), $id]); flash('Produto atualizado.');
        }
        if (isset($_POST['budget'])) {
            $budgetValue = trim(str_replace(',', '.', $_POST['budget']));
            $q = db()->prepare('UPDATE lists SET budget=? WHERE id=? AND user_id=?');
            $q->execute([$budgetValue === '' ? null : max(0, (float)$budgetValue), $id, $user['id']]);
        }
    } elseif ($action === 'delete-item') {
        $q = db()->prepare('DELETE FROM items WHERE id=? AND list_id=?');
        $q->execute([(int)($_POST['item_id'] ?? 0), $id]); flash('Produto excluído.');
    } elseif ($action === 'save') {
        $name = trim($_POST['list_name'] ?? '');
        $budgetRaw = trim(str_replace(',', '.', $_POST['budget'] ?? ''));
        $budget = $budgetRaw === '' ? null : max(0, (float)$budgetRaw);
        if ($name === '') { flash('O nome da lista é obrigatório.', 'error'); }
        else {
            $q = db()->prepare('UPDATE lists SET name=?,budget=? WHERE id=? AND user_id=?');
            $q->execute([$name, $budget, $id, $user['id']]); flash('Lista salva com sucesso.');
        }
    } elseif ($action === 'finish') {
        $q = db()->prepare("UPDATE lists SET status='finished' WHERE id=? AND user_id=?");
        $q->execute([$id, $user['id']]); flash('Lista finalizada.');
    }
    header('Location: lista.php?id=' . $id); exit;
}

$q = db()->prepare('SELECT * FROM items WHERE list_id=? ORDER BY id');
$q->execute([$id]); $items = $q->fetchAll();
$totalQty = 0; $totalValue = 0;
foreach ($items as $item) { $totalQty += (float)$item['quantity']; $totalValue += (float)$item['quantity'] * (float)$item['unit_price']; }
$budget = ($list['budget'] ?? null) === null ? null : (float)$list['budget'];
$remaining = $budget === null ? null : $budget - $totalValue;
$notice = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$locked = $list['status'] === 'finished';
function money(float $value): string { return 'R$ ' . number_format($value, 2, ',', '.'); }
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?=h($list['name'])?> — MeuCarrinho</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="app-page">
    <header class="topbar"><a class="brand" href="dashboard.php"><span class="brand-mark">m</span> MeuCarrinho</a>
        <nav class="top-actions"><a class="nav-link" href="dashboard.php">← Minhas listas</a><a class="nav-link"
                href="logout.php">Sair <span>↗</span></a><span
                class="avatar"><?=h(mb_strtoupper(mb_substr($user['name'], 0, 1)))?></span></nav>
    </header>
    <main class="page-wrap list-page"><a href="dashboard.php" class="back-link">← Voltar para minhas
            listas</a><?php if ($notice): ?><div class="alert alert-<?=h($notice[1])?>"><?=h($notice[0])?></div>
        <?php endif ?>
        <section class="list-title-row">
            <div><span class="eyebrow">LISTA DE COMPRAS</span>
                <h1><?=h($list['name'])?></h1><span
                    class="status status-<?=h($list['status'])?>"><i></i><?=$locked ? 'Finalizada' : 'Pendente'?></span>
            </div>
            <div class="list-header-actions"><?php if (!$locked): ?><button class="button button-outline"
                    data-open="finish-list">Finalizar lista</button><?php endif ?><form method="post"
                    data-confirm="Excluir esta lista e todos os produtos dela? Esta ação não pode ser desfeita."><input
                        type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="list_id"
                        value="<?=$id?>"><input type="hidden" name="action" value="delete-list"><button
                        class="button button-delete">Excluir lista</button></form>
            </div>
        </section>
        <section class="editor-card">
            <div class="editor-heading">
                <div>
                    <h2>Produtos</h2>
                    <p><span id="item-count"><?=count($items)?></span>
                        <?=count($items) === 1 ? 'produto adicionado' : 'produtos adicionados'?></p>
                </div>
            </div>
            <div class="budget-row"><label for="budget-input">Orçamento
                    <span>(opcional)</span></label><?php if (!$locked): ?><input id="budget-input" form="save-list"
                    name="budget" type="number" min="0" step="0.01" placeholder="Defina seu limite"
                    value="<?=$budget === null ? '' : h(number_format($budget, 2, '.', ''))?>"><?php else: ?><strong><?= $budget === null ? 'Não definido' : money($budget) ?></strong><?php endif ?>
                <div class="budget-balance"><span>Saldo disponível</span><strong id="budget-remaining"
                        class="<?=$remaining !== null && $remaining < 0 ? 'over-budget' : ''?>"><?=$remaining === null ? '—' : money($remaining)?></strong>
                </div>
            </div>
            <div class="table-wrap">
                <table class="shopping-table">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Quantidade</th>
                            <th>Valor unitário</th>
                            <th>Valor total</th><?php if (!$locked): ?><th>Ações</th><?php endif ?>
                        </tr>
                    </thead>
                    <tbody id="items-body">
                        <?php foreach ($items as $item): $line = (float)$item['quantity'] * (float)$item['unit_price']; ?>
                        <tr>
                            <td class="product-name"><?=h($item['name'])?></td>
                            <td><?=number_format((float)$item['quantity'], 2, ',', '.')?></td>
                            <td><?=money((float)$item['unit_price'])?></td>
                            <td class="line-total"><?=money($line)?></td><?php if (!$locked): ?><td class="row-actions">
                                <button type="button" class="icon-button" aria-label="Editar produto" data-edit
                                    data-id="<?=(int)$item['id']?>" data-name="<?=h($item['name'])?>"
                                    data-quantity="<?=h((string)$item['quantity'])?>"
                                    data-price="<?=h((string)$item['unit_price'])?>">✎</button>
                                <form method="post" class="inline-form" data-confirm="Excluir este produto?"><input
                                        type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden"
                                        name="list_id" value="<?=$id?>"><input type="hidden" name="action"
                                        value="delete-item"><input type="hidden" name="item_id"
                                        value="<?=(int)$item['id']?>"><button class="icon-button danger"
                                        aria-label="Excluir produto">×</button></form>
                            </td><?php endif ?>
                        </tr><?php endforeach ?>
                        <?php if (!$locked): ?><tr id="new-item-row" class="new-item-row">
                            <td><input form="item-form" name="item_name" maxlength="160" placeholder="Nome do produto"
                                    required></td>
                            <td><input form="item-form" name="quantity" type="number" min="0" step="0.01" value="1"
                                    aria-label="Quantidade"></td>
                            <td><input form="item-form" name="unit_price" type="number" min="0" step="0.01" value="0"
                                    aria-label="Valor unitário"></td>
                            <td class="line-total" id="new-item-total">R$ 0,00</td>
                            <td>
                                <form id="item-form" method="post"><input type="hidden" name="csrf"
                                        value="<?=h(csrf_token())?>"><input type="hidden" name="list_id"
                                        value="<?=$id?>"><input type="hidden" name="action" value="add"><input
                                        type="hidden" name="item_id" value=""><button type="submit"
                                        class="add-inline-button" aria-label="Adicionar produto"
                                        title="Adicionar produto">＋</button><button type="button"
                                        class="cancel-inline-button" id="cancel-inline-edit" hidden>Cancelar</button>
                                </form>
                            </td>
                        </tr><?php endif ?>
                    </tbody>
                </table>
            </div><?php if (!$locked): ?><p class="inline-hint">Preencha os campos e pressione ＋ para incluir. A linha
                de inclusão fica abaixo do último produto.</p><?php elseif (!$items): ?><div class="empty-products">
                <span>☷</span>
                <p>Esta lista não tem produtos.</p>
            </div><?php endif ?>
            <div class="totals">
                <div><span>Quantidade de produtos</span><strong><?=number_format($totalQty, 2, ',', '.')?></strong>
                </div>
                <div><span>Valor total</span><strong class="grand-total" id="grand-total"
                        data-total="<?=number_format($totalValue, 2, '.', '')?>"><?=money($totalValue)?></strong></div>
            </div>
            <?php if (!$locked): ?><form method="post" class="save-row" id="save-list"><input type="hidden" name="csrf"
                    value="<?=h(csrf_token())?>"><input type="hidden" name="list_id" value="<?=$id?>"><input
                    type="hidden" name="action" value="save"><input type="hidden" name="list_name"
                    value="<?=h($list['name'])?>"><span>O orçamento é salvo ao pressionar “Salvar lista”.</span><button
                    class="button button-primary">Salvar lista <span>→</span></button></form><?php else: ?><div
                class="locked-note">✓ Esta lista foi finalizada e está salva.</div><?php endif ?>
        </section>
        <footer class="page-footer">Um passo de cada vez, uma compra mais tranquila.</footer>
    </main>
    <?php if (!$locked): ?><dialog id="finish-list" class="modal">
        <form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden"
                name="list_id" value="<?=$id?>"><input type="hidden" name="action" value="finish"><button type="button"
                class="modal-close" data-close>×</button><span class="eyebrow">TUDO PRONTO?</span>
            <h2>Finalizar lista</h2>
            <p>Depois de finalizar, esta lista fica salva e não poderá ser alterada.</p>
            <div class="modal-actions"><button type="button" class="button button-quiet" data-close>Continuar
                    editando</button><button class="button button-primary">Finalizar lista</button></div>
        </form>
    </dialog><?php endif ?><script src="assets/app.js"></script>
</body>

</html>