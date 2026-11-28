<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'ROVELIA | La mode au quotidien';
$statement = $pdo->query(
    "SELECT p.id_produit, p.nom_produit, p.slug, p.prix,
            COALESCE((SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
                THEN GREATEST(0, p.prix * (1 - pr.valeur_reduction / 100))
                ELSE GREATEST(0, p.prix - pr.valeur_reduction) END)
                FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
                WHERE pp.id_produit = p.id_produit AND pr.active = 1
                  AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()), p.prix) AS prix_actuel,
            c.nom_categorie,
            (SELECT chemin_image FROM product_images pi
             WHERE pi.id_produit = p.id_produit
             ORDER BY pi.image_principale DESC, pi.ordre_affichage ASC, pi.id_image ASC LIMIT 1) AS image,
            (SELECT pv.id_variante FROM product_variants pv
             WHERE pv.id_produit = p.id_produit AND pv.actif = 1 AND pv.stock > 0
             ORDER BY pv.id_variante ASC LIMIT 1) AS default_variant_id
     FROM products p
     JOIN categories c ON c.id_categorie = p.id_categorie
     WHERE p.statut = 'actif'
     ORDER BY p.produit_populaire DESC, p.date_ajout DESC LIMIT 4"
);
$products = $statement->fetchAll();
$dbCategories = $pdo->query(
    "SELECT id_categorie, nom_categorie, image
     FROM categories WHERE actif = 1 ORDER BY nom_categorie"
)->fetchAll();
$categoryFallbackImages = [
    'sacs' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=900&q=80',
    'chaussures' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?auto=format&fit=crop&w=900&q=80',
    'vêtements' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80',
    'bijoux' => 'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=900&q=80',
    'beaute' => 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=900&q=80',
    'beauté' => 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=900&q=80',
    'accessoires' => 'https://images.unsplash.com/photo-1611652022419-a9419f74343d?auto=format&fit=crop&w=900&q=80',
];

require __DIR__ . '/includes/header.php';
?>
<section class="hero-home" aria-label="Collection ROVELIA">
    <div class="hero-home-slider">
        <div class="hero-home-slide is-active">
            <div class="hero-home-copy">
                <div class="hero-home-copy-inner">
                    <span class="hero-kicker">ROVÉLIA</span>
                    <h1>Votre style,<br><span>en toute liberté.</span></h1>
                    <p>Découvrez une collection élégante et tendance, pour toutes les occasions.</p>
                    <a class="btn-hero" href="<?= h(app_url('pages/boutique.php')) ?>">Découvrir la collection <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <div class="hero-home-media">
                <img src="<?= h(asset_url('assets/images/banners/hero-rovelia1.png')) ?>" alt="Femme élégante portant la collection ROVELIA">
            </div>
        </div>
        <div class="hero-home-slide">
            <div class="hero-home-copy">
                <div class="hero-home-copy-inner">
                    <span class="hero-kicker">NOUVELLE COLLECTION</span>
                    <h1>L'élégance,<br><span>au quotidien.</span></h1>
                    <p>Des pièces raffinées, pensées pour révéler votre allure avec confiance.</p>
                    <a class="btn-hero" href="<?= h(app_url('pages/boutique.php')) ?>">Voir la collection <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <div class="hero-home-media">
                <img src="<?= h(asset_url('assets/images/banners/hero-rovelia2.png')) ?>" alt="Collection élégante ROVELIA">
            </div>
        </div>
        <div class="hero-home-slide">
            <div class="hero-home-copy">
                <div class="hero-home-copy-inner">
                    <span class="hero-kicker">ROVÉLIA</span>
                    <h1>Osez<br><span>votre signature.</span></h1>
                    <p>Accessoires, sacs et tenues choisis pour sublimer chaque moment.</p>
                    <a class="btn-hero" href="<?= h(app_url('pages/boutique.php')) ?>">Découvrir maintenant <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <div class="hero-home-media">
                <img src="<?= h(asset_url('assets/images/banners/hero-rovelia3.png')) ?>" alt="Style signature ROVELIA">
            </div>
        </div>
        <button class="hero-nav hero-nav-prev" type="button" aria-label="Diapositive précédente"><i class="bi bi-chevron-left"></i></button>
        <button class="hero-nav hero-nav-next" type="button" aria-label="Diapositive suivante"><i class="bi bi-chevron-right"></i></button>
        <div class="hero-dots" aria-label="Navigation du diaporama">
            <button class="is-active" type="button" aria-label="Diapositive 1"></button>
            <button type="button" aria-label="Diapositive 2"></button>
            <button type="button" aria-label="Diapositive 3"></button>
        </div>
    </div>
</section>

<section class="section home-categories">
    <div class="container">
        <div class="section-title-wrap">
            <span class="section-line"></span>
            <h2 class="section-title">Nos catégories</h2>
            <span class="section-line"></span>
        </div>
        <div class="categories-grid">
            <?php foreach ($dbCategories as $category):
                $categoryKey = mb_strtolower($category['nom_categorie']);
                $categoryImage = $category['image'] ?: ($categoryFallbackImages[$categoryKey] ?? '');
                $href = app_url('pages/boutique.php?categorie=' . (int) $category['id_categorie']);
            ?>
                <a class="category-tile" href="<?= h($href) ?>">
                    <span class="category-tile-image">
                        <?php if ($categoryImage): ?>
                            <img src="<?= h(asset_url($categoryImage)) ?>" alt="<?= h($category['nom_categorie']) ?>">
                        <?php endif; ?>
                    </span>
                    <span class="category-tile-name"><?= h($category['nom_categorie']) ?> <i class="bi bi-arrow-right"></i></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-favorites">
    <div class="container">
        <div class="section-title-wrap">
            <span class="section-line"></span>
            <h2 class="section-title">Nos coups de cœur</h2>
            <span class="section-line"></span>
        </div>
        <?php if (!$products): ?>
            <div class="empty-state">La collection arrive bientôt. Revenez nous voir très prochainement.</div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-6 col-lg-3">
                        <article class="product-card">
                            <a class="product-image" href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>">
                                <?php if ($product['image']): ?>
                                    <img src="<?= h(asset_url($product['image'])) ?>" alt="<?= h($product['nom_produit']) ?>">
                                <?php else: ?>
                                    <span class="product-placeholder">ROVELIA</span>
                                <?php endif; ?>
                            </a>
                            <div class="product-info">
                                <span class="product-category"><?= h($product['nom_categorie']) ?></span>
                                <h3><a href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>"><?= h($product['nom_produit']) ?></a></h3>
                                <span class="product-price"><?php if ((float) $product['prix_actuel'] < (float) $product['prix']): ?><del class="text-secondary fw-normal"><?= money($product['prix']) ?></del> <?php endif; ?><?= money($product['prix_actuel']) ?></span>
                                <?php if (!empty($product['default_variant_id'])): ?>
                                    <form class="home-add-form" action="<?= h(app_url('actions/actions.php')) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="add_to_cart">
                                        <input type="hidden" name="id_produit" value="<?= (int) $product['id_produit'] ?>">
                                        <input type="hidden" name="id_variante" value="<?= (int) $product['default_variant_id'] ?>">
                                        <input type="hidden" name="quantite" value="1">
                                        <button class="shop-add-btn" type="submit"><i class="bi bi-bag"></i> Ajouter au panier</button>
                                    </form>
                                <?php else: ?>
                                    <a class="shop-add-btn" href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>"><i class="bi bi-eye"></i> Voir le produit</a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section about-section" id="apropos">
    <div class="container">
        <div class="about-banner">
            <div class="about-copy">
                <span class="about-kicker">Notre univers</span>
                <h2>À propos de ROVELIA</h2>
                <p>ROVELIA est une boutique pensée pour les femmes qui aiment le style simple, élégant et accessible. Chaque pièce est choisie avec soin pour accompagner vos moments quotidiens comme vos occasions les plus importantes.</p>
                <p>Notre mission est de vous proposer des articles raffinés, faciles à porter et soigneusement sélectionnés pour révéler votre personnalité avec confiance.</p>
                <a class="btn-about" href="<?= h(app_url('pages/boutique.php')) ?>">Découvrir la boutique <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="about-values">
                <article class="about-value">
                    <i class="bi bi-patch-check"></i>
                    <h3>Qualité</h3>
                    <p>Des pièces bien choisies avec une attention particulière aux détails.</p>
                </article>
                <article class="about-value">
                    <i class="bi bi-stars"></i>
                    <h3>Élégance</h3>
                    <p>Des styles simples, modernes et faciles à adopter au quotidien.</p>
                </article>
                <article class="about-value">
                    <i class="bi bi-shield-check"></i>
                    <h3>Confiance</h3>
                    <p>Des achats simples avec paiement à la livraison partout au Maroc.</p>
                </article>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

