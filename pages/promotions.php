<?php
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Promotions | ROVELIA';
$search = trim((string) ($_GET['q'] ?? ''));
$sort = (string) ($_GET['tri'] ?? 'reduction');

$sortOptions = [
    'reduction' => 'reduction DESC, p.nom_produit ASC',
    'recent' => 'p.date_ajout DESC, p.id_produit DESC',
    'prix-croissant' => 'prix_actuel ASC, p.nom_produit ASC',
    'prix-decroissant' => 'prix_actuel DESC, p.nom_produit ASC',
];
$orderBy = $sortOptions[$sort] ?? $sortOptions['reduction'];

$promoExpr = "COALESCE((SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
    THEN GREATEST(0, p.prix * (1 - pr.valeur_reduction / 100))
    ELSE GREATEST(0, p.prix - pr.valeur_reduction) END)
    FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
    WHERE pp.id_produit = p.id_produit AND pr.active = 1
      AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()), p.prix)";

$where = ["p.statut = 'actif'", "EXISTS (
    SELECT 1 FROM product_promotions pp
    JOIN promotions pr ON pr.id_promotion = pp.id_promotion
    WHERE pp.id_produit = p.id_produit AND pr.active = 1
      AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()
)"];
$parameters = [];

if ($search !== '') {
    $where[] = '(p.nom_produit LIKE ? OR p.description LIKE ? OR c.nom_categorie LIKE ?)';
    $like = '%' . $search . '%';
    $parameters[] = $like;
    $parameters[] = $like;
    $parameters[] = $like;
}

$query = "SELECT p.id_produit, p.nom_produit, p.slug, p.prix, p.produit_populaire, p.date_ajout,
                 $promoExpr AS prix_actuel,
                 ROUND((1 - ($promoExpr / NULLIF(p.prix, 0))) * 100) AS reduction,
                 c.nom_categorie,
                 (SELECT chemin_image FROM product_images pi
                  WHERE pi.id_produit = p.id_produit
                  ORDER BY pi.image_principale DESC, pi.ordre_affichage ASC, pi.id_image ASC LIMIT 1) AS image,
                 (SELECT pv.id_variante FROM product_variants pv
                  WHERE pv.id_produit = p.id_produit AND pv.actif = 1 AND pv.stock > 0
                  ORDER BY pv.id_variante ASC LIMIT 1) AS default_variant_id
          FROM products p
          JOIN categories c ON c.id_categorie = p.id_categorie
          WHERE " . implode(' AND ', $where) . "
          ORDER BY $orderBy";

$statement = $pdo->prepare($query);
$statement->execute($parameters);
$products = $statement->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<section class="promotions-hero">
    <div class="container">
        <span class="promotions-kicker">Les bonnes affaires ROVÉLIA</span>
        <h1>Nos promotions</h1>
        <p>Découvrez les pièces sélectionnées à prix doux, pour un style élégant toute l’année.</p>
    </div>
</section>

<section class="promotions-catalog">
    <div class="container">
        <nav class="shop-breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= h(app_url('index.php')) ?>"><i class="bi bi-house-door"></i></a>
            <span>/</span>
            <span>Promotions</span>
        </nav>

        <div class="promotions-toolbar">
            <div>
                <span class="promotions-count"><i class="bi bi-tag"></i> <?= count($products) ?> produit<?= count($products) > 1 ? 's' : '' ?> en promotion</span>
                <h2><i class="bi bi-bag"></i> Les produits</h2>
            </div>
            <form class="promotions-filter" method="get">
                <?php if ($search !== ''): ?>
                    <input type="hidden" name="q" value="<?= h($search) ?>">
                <?php endif; ?>
                <label for="promotion-sort">Trier par</label>
                <select id="promotion-sort" class="form-select" name="tri" onchange="this.form.submit()">
                    <option value="reduction" <?= $sort === 'reduction' ? 'selected' : '' ?>>Plus forte réduction</option>
                    <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                    <option value="prix-croissant" <?= $sort === 'prix-croissant' ? 'selected' : '' ?>>Prix croissant</option>
                    <option value="prix-decroissant" <?= $sort === 'prix-decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
                </select>
            </form>
        </div>

        <?php if (!$products): ?>
            <div class="empty-state">Aucune promotion n’est disponible pour le moment.</div>
        <?php else: ?>
            <div class="promotions-grid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $current = (float) $product['prix_actuel'];
                    $original = (float) $product['prix'];
                    $discount = (int) round((1 - ($current / max($original, 0.01))) * 100);
                    ?>
                    <article class="promotion-card">
                        <div class="promotion-card-media">
                            <span class="promotion-badge" aria-label="<?= $discount ?> pour cent de remise">
                                <span>-<?= $discount ?>%</span>
                            </span>
                            <a href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>">
                                <?php if ($product['image']): ?>
                                    <img src="<?= h(asset_url($product['image'])) ?>" alt="<?= h($product['nom_produit']) ?>">
                                <?php else: ?>
                                    <span class="product-placeholder">ROVELIA</span>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="promotion-card-body">
                            <span class="promotion-category"><?= h($product['nom_categorie']) ?></span>
                            <h3><a href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>"><?= h($product['nom_produit']) ?></a></h3>
                            <div class="promotion-price-row">
                                <strong><?= money($current) ?></strong>
                                <del><?= money($original) ?></del>
                            </div>
                            <?php if (!empty($product['default_variant_id'])): ?>
                                <form action="<?= h(app_url('actions/actions.php')) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="id_produit" value="<?= (int) $product['id_produit'] ?>">
                                    <input type="hidden" name="id_variante" value="<?= (int) $product['default_variant_id'] ?>">
                                    <input type="hidden" name="quantite" value="1">
                                    <button class="promotion-add-btn" type="submit"><i class="bi bi-bag"></i> Ajouter au panier</button>
                                </form>
                            <?php else: ?>
                                <a class="promotion-add-btn" href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>"><i class="bi bi-eye"></i> Voir le produit</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
