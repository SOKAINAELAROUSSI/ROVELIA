<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$statuses = ['en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree', 'annulee'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = filter_input(INPUT_POST, 'id_commande', FILTER_VALIDATE_INT);
    $newStatus = (string) ($_POST['statut'] ?? '');
    if (!$orderId || !in_array($newStatus, $statuses, true)) {
        set_flash('error', 'Statut de commande invalide.');
        redirect('admin/commandes.php');
    }

    try {
        $pdo->beginTransaction();
        $statement = $pdo->prepare('SELECT statut FROM orders WHERE id_commande = ? FOR UPDATE');
        $statement->execute([$orderId]);
        $oldStatus = $statement->fetchColumn();
        if ($oldStatus === false) {
            throw new RuntimeException('Commande introuvable.');
        }
        if ($oldStatus !== $newStatus && ($oldStatus === 'annulee' || $newStatus === 'annulee')) {
            $statement = $pdo->prepare('SELECT id_variante, quantite FROM order_items WHERE id_commande = ? AND id_variante IS NOT NULL FOR UPDATE');
            $statement->execute([$orderId]);
            $lines = $statement->fetchAll();
            foreach ($lines as $line) {
                if ($newStatus === 'annulee') {
                    $stockUpdate = $pdo->prepare('UPDATE product_variants SET stock = stock + ? WHERE id_variante = ?');
                    $stockUpdate->execute([$line['quantite'], $line['id_variante']]);
                } else {
                    $stockUpdate = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id_variante = ? AND stock >= ?');
                    $stockUpdate->execute([$line['quantite'], $line['id_variante'], $line['quantite']]);
                    if ($stockUpdate->rowCount() !== 1) {
                        throw new RuntimeException('Stock insuffisant pour réactiver cette commande.');
                    }
                }
            }
        }
        $paymentStatus = $newStatus === 'livree' ? 'paye' : 'non_paye';
        $statement = $pdo->prepare('UPDATE orders SET statut = ?, statut_paiement = ? WHERE id_commande = ?');
        $statement->execute([$newStatus, $paymentStatus, $orderId]);
        $pdo->commit();
        set_flash('success', 'Le statut de la commande a été mis à jour.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (!$exception instanceof RuntimeException) {
            error_log('ROVELIA order status update failed: ' . $exception->getMessage());
            set_flash('error', 'Impossible de modifier cette commande.');
        } else {
            set_flash('error', $exception->getMessage());
        }
    }
    redirect('admin/commandes.php');
}

$orders = $pdo->query('SELECT * FROM orders ORDER BY date_commande DESC')->fetchAll();
$lineQuery = $pdo->prepare(
    'SELECT nom_produit_snapshot, reference_snapshot, taille_snapshot, couleur_snapshot,
            prix_unitaire, quantite, sous_total
     FROM order_items WHERE id_commande = ? ORDER BY id_ligne_commande'
);
$pageTitle = 'Commandes | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main"><section class="dashboard-content admin-page-content">
<div>
    <div class="d-flex justify-content-between align-items-center mb-3"><h1 class="serif">Commandes</h1><a class="btn-outline-rovelia" href="<?= h(app_url('admin/dashboard.php')) ?>">← Tableau de bord</a></div>
    <?php if (!$orders): ?><div class="empty-state">Aucune commande reçue.</div><?php endif; ?>
    <?php foreach ($orders as $order): ?>
        <article class="form-panel mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div><span class="eyebrow"><?= h($order['numero_commande']) ?></span><h2 class="h4 serif mb-1"><?= h($order['nom_client']) ?> · <?= money($order['total_commande']) ?></h2><p class="text-secondary mb-2"><?= h($order['date_commande']) ?> · <?= h($order['telephone']) ?></p></div>
                <form class="d-flex align-items-start gap-2" method="post" action="<?= h(app_url('admin/commandes.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id_commande" value="<?= (int) $order['id_commande'] ?>"><select class="form-select" name="statut"><?php foreach ($statuses as $status): ?><option value="<?= h($status) ?>" <?= $order['statut'] === $status ? 'selected' : '' ?>><?= h(ucfirst(str_replace('_', ' ', $status))) ?></option><?php endforeach; ?></select><button class="btn-rovelia" type="submit">Mettre à jour</button></form>
            </div>
            <p class="mb-1"><strong>Adresse :</strong> <?= h($order['adresse_complete']) ?>, <?= h($order['ville_snapshot']) ?></p>
            <?php if ($order['informations_complementaires']): ?><p class="text-secondary"><?= h($order['informations_complementaires']) ?></p><?php endif; ?>
            <?php $lineQuery->execute([$order['id_commande']]); $lines = $lineQuery->fetchAll(); ?>
            <div class="table-responsive mt-3"><table class="table table-sm mb-0"><thead><tr><th>Article</th><th>Option</th><th>Quantité</th><th>Prix</th></tr></thead><tbody>
                <?php foreach ($lines as $line): ?><tr><td><?= h($line['nom_produit_snapshot']) ?></td><td><?= h(implode(' · ', array_filter([$line['taille_snapshot'], $line['couleur_snapshot']])) ?: 'Standard') ?></td><td><?= (int) $line['quantite'] ?></td><td><?= money($line['sous_total']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
            <p class="text-secondary small mt-2 mb-0">Sous-total <?= money($order['sous_total']) ?> · Livraison <?= money($order['frais_livraison']) ?> · Paiement : <?= h($order['statut_paiement']) ?></p>
        </article>
    <?php endforeach; ?>
</div></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
