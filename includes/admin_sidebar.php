<?php
$adminPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '.php');
$unreadMessages = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_name = 'contact_messages'"
)->fetchColumn();
if ($unreadMessages > 0) {
    $unreadMessages = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE lu = 0')->fetchColumn();
} else {
    $unreadMessages = 0;
}

$adminLinks = [
    'dashboard' => ['dashboard.php', 'grid-1x2', 'Vue d’ensemble'],
    'produits' => ['produits.php', 'bag', 'Produits'],
    'categories' => ['categories.php', 'tags', 'Catégories'],
    'commandes' => ['commandes.php', 'receipt', 'Commandes'],
    'messages' => ['messages.php', 'chat-dots', 'Messages'],
    'promotions' => ['promotions.php', 'percent', 'Promotions'],
    'livraison' => ['livraison.php', 'truck', 'Livraison'],
    'parametres' => ['parametres.php', 'gear', 'Paramètres'],
];
?>
<input class="admin-menu-toggle" type="checkbox" id="adminMenuToggle" aria-label="Ouvrir le menu administration">
<label class="admin-menu-button" for="adminMenuToggle" aria-label="Ouvrir le menu administration">
    <i class="bi bi-list"></i>
</label>
<label class="admin-menu-overlay" for="adminMenuToggle" aria-label="Fermer le menu administration"></label>
<aside class="dashboard-sidebar" aria-label="Navigation administration">
    <a class="dashboard-brand" href="<?= h(app_url('admin/dashboard.php')) ?>">
        <img src="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>" alt="ROVELIA">
        <span>ROVELIA</span>
    </a>
    <nav class="dashboard-nav">
        <?php foreach ($adminLinks as $key => [$file, $icon, $label]): ?>
            <a class="<?= $adminPage === $key ? 'is-active' : '' ?>" href="<?= h(app_url('admin/' . $file)) ?>">
                <i class="bi bi-<?= $icon ?>"></i>
                <span><?= h($label) ?></span>
                <?php if ($key === 'messages' && $unreadMessages > 0): ?>
                    <b><?= $unreadMessages ?></b>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <form class="dashboard-sidebar-logout" method="post" action="<?= h(app_url('actions/auth.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit"><i class="bi bi-box-arrow-right"></i><span>Déconnexion</span></button>
    </form>
</aside>
