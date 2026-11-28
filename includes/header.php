<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'ROVELIA | La mode au quotidien';
$flash = take_flash();
$currentPath = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#722f37">
    <title><?= h($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>">
    <link rel="shortcut icon" href="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(app_url('assets/css/style.css?v=66')) ?>">
    <script defer src="<?= h(app_url('assets/js/main.js?v=7')) ?>"></script>
</head>
<body class="<?= preg_match('~/admin/~', str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '')) ? 'admin-layout' : '' ?>">
<div class="topbar  ">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <?php
            $announcementOffer = site_setting('announcement_offer');
            if ($announcementOffer === '') {
                ensure_site_settings();
                $firstOrderOffer = $pdo->prepare(
                    "SELECT valeur_reduction
                     FROM promotions
                     WHERE nom_promotion = 'Première commande'
                       AND active = 1
                     LIMIT 1"
                );
                $firstOrderOffer->execute();
                $firstOrderValue = $firstOrderOffer->fetchColumn();
                if ($firstOrderValue !== false) {
                    $announcementOffer = '-' . rtrim(rtrim(number_format((float) $firstOrderValue, 2, '.', ''), '0'), '.') . '% sur votre première commande';
                }
            }
            $announcementPhone = preg_replace('/\D+/', '', site_setting('phone_number')) ?: '';
            $announcementWhatsapp = whatsapp_number();
            ?>
            <div class="topbar-announcement">
                <?php if ($announcementOffer !== ''): ?>
                    <a class="topbar-offer" href="<?= h(app_url('pages/promotions.php')) ?>">
                        <span class="topbar-offer-icon" aria-hidden="true">%</span>
                        <span><?= h($announcementOffer) ?></span>
                    </a>
                    <span class="topbar-promo-sticker" aria-hidden="true"><i class="bi bi-tag-fill"></i><small>OFFRE</small></span>
                <?php endif; ?>
            </div>
            <div class="topbar-contact">
                <?php if ($announcementPhone !== ''): ?>
                    <a class="topbar-phone" href="tel:+<?= h($announcementPhone) ?>"><i class="bi bi-telephone"></i> +<?= h($announcementPhone) ?></a>
                <?php elseif ($announcementWhatsapp !== ''): ?>
                    <a class="topbar-phone" href="<?= h(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp"></i> +<?= h($announcementWhatsapp) ?></a>
                <?php endif; ?>
                <span class="topbar-delivery"><i class="bi bi-truck"></i> <?= h(site_setting('delivery_text', 'Livraison rapide partout au Maroc')) ?></span>
            </div>
        </div>
        
    </div>
</div>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= h(app_url('index.php')) ?>" aria-label="ROVELIA - Accueil">
            <img class="brand-logo" src="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>" alt="ROVELIA">
        </a>
        <button class="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false"><i class="bi bi-list"></i></button>
        <nav class="main-nav" aria-label="Navigation principale">
            <a href="<?= h(app_url('index.php')) ?>">Accueil</a>
            <a href="<?= h(app_url('pages/boutique.php')) ?>">Boutique</a>
            <a href="<?= h(app_url('pages/promotions.php')) ?>">Promotions</a>
            <a href="<?= h(app_url('index.php#apropos')) ?>">À propos</a>
            <a href="<?= h(app_url('pages/contact.php')) ?>">Contact</a>
        </nav>
        <div class="header-actions">
            <button class="icon-action search-toggle" type="button" aria-label="Rechercher" aria-expanded="false" data-search-toggle><i class="bi bi-search"></i></button>
            <a class="icon-action" href="<?= h(app_url('pages/panier.php')) ?>" aria-label="Panier"><i class="bi bi-bag"></i><span class="icon-badge"><?= cart_count() ?></span></a>
        </div>
        <form class="header-search" action="<?= h(app_url('pages/boutique.php')) ?>" method="get" role="search" id="headerSearchForm">
            <input type="search" name="q" placeholder="Rechercher un produit..." aria-label="Rechercher un produit">
            <button type="submit" aria-label="Rechercher"><i class="bi bi-search"></i></button>
        </form>
    </div>
</header>
<main>
<?php if ($flash): ?>
    <div class="container pt-3">
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-0" role="status"><?= h($flash['message']) ?></div>
    </div>
<?php endif; ?>

