<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS contact_messages (
        id_message INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        message TEXT NOT NULL,
        lu BOOLEAN DEFAULT FALSE,
        date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_contact_message_read (lu),
        INDEX idx_contact_message_date (date_envoi)
    ) ENGINE=InnoDB'
);

$stats = [
    'products' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE statut = 'actif'")->fetchColumn(),
    'orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE statut = 'en_attente'")->fetchColumn(),
    'revenue' => (float) $pdo->query("SELECT COALESCE(SUM(total_commande), 0) FROM orders WHERE statut = 'livree'")->fetchColumn(),
    'out_of_stock' => (int) $pdo->query("SELECT COUNT(*) FROM product_variants WHERE actif = 1 AND stock = 0")->fetchColumn(),
    'messages' => (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE lu = 0')->fetchColumn(),
];
$recentOrders = $pdo->query('SELECT numero_commande, nom_client, total_commande, statut, date_commande FROM orders ORDER BY date_commande DESC LIMIT 8')->fetchAll();
$pageTitle = 'Tableau de bord | ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
    <div class="dashboard-main">
        <section class="dashboard-content">
    <div class="dashboard-header">
        <div>
            <span class="dashboard-kicker">Administration ROVELIA</span>
            <h1>Tableau de bord</h1>
            <p>Bonjour <?= h((string) ($_SESSION['admin_name'] ?? '')) ?>, voici l’activité de votre boutique.</p>
        </div>
        <a class="dashboard-view-site" href="<?= h(app_url('index.php')) ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a>
    </div>
    <div class="dashboard-stats">
        <?php
        $statCards = [
            ['label' => 'Produits actifs', 'value' => $stats['products'], 'icon' => 'bi-bag'],
            ['label' => 'Commandes reçues', 'value' => $stats['orders'], 'icon' => 'bi-receipt'],
            ['label' => 'En attente', 'value' => $stats['pending'], 'icon' => 'bi-clock-history'],
            ['label' => 'Chiffre d’affaires livré', 'value' => money($stats['revenue']), 'icon' => 'bi-wallet2'],
            ['label' => 'Variantes épuisées', 'value' => $stats['out_of_stock'], 'icon' => 'bi-box-seam'],
            ['label' => 'Messages non lus', 'value' => $stats['messages'], 'icon' => 'bi-chat-dots'],
        ];
        foreach ($statCards as $card):
        ?>
            <article class="stat-card dashboard-stat">
                <div class="dashboard-stat-icon"><i class="bi <?= $card['icon'] ?>"></i></div>
                <div>
                    <span><?= h($card['label']) ?></span>
                    <strong><?= h((string) $card['value']) ?></strong>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="form-panel dashboard-orders">
        <div class="dashboard-orders-heading">
            <div>
                <span>Activité récente</span>
                <h2>Commandes récentes</h2>
            </div>
            <a href="<?= h(app_url('admin/commandes.php')) ?>">Voir toutes <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Référence</th><th>Cliente</th><th>Date</th><th>Statut</th><th>Total</th></tr></thead>
            <tbody><?php foreach ($recentOrders as $order): ?><tr>
                <td><?= h($order['numero_commande']) ?></td><td><?= h($order['nom_client']) ?></td><td><?= h($order['date_commande']) ?></td><td><?= h(str_replace('_', ' ', $order['statut'])) ?></td><td><?= money($order['total_commande']) ?></td>
            </tr><?php endforeach; ?>
            <?php if (!$recentOrders): ?><tr><td colspan="5" class="text-secondary">Aucune commande pour le moment.</td></tr><?php endif; ?></tbody>
        </table></div>
    </div>
</div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
