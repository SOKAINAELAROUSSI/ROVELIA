<?php
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Boutique | ROVELIA';
$categories = $pdo->query(
    "SELECT c.id_categorie, c.nom_categorie, COUNT(p.id_produit) AS total
     FROM categories c
     LEFT JOIN products p ON p.id_categorie = c.id_categorie AND p.statut = 'actif'
     WHERE c.actif = 1
     GROUP BY c.id_categorie, c.nom_categorie
     ORDER BY c.nom_categorie"
)->fetchAll();

$search = trim((string) ($_GET['q'] ?? ''));
$selectedCategories = $_GET['categorie'] ?? [];
if (!is_array($selectedCategories)) {
    $selectedCategories = $selectedCategories !== '' ? [$selectedCategories] : [];
}
$selectedCategories = array_values(array_unique(array_filter(array_map('intval', $selectedCategories), static fn ($id) => $id > 0)));
$sort = (string) ($_GET['tri'] ?? 'recent');
$priceMin = filter_input(INPUT_GET, 'prix_min', FILTER_VALIDATE_FLOAT);
$priceMax = filter_input(INPUT_GET, 'prix_max', FILTER_VALIDATE_FLOAT);
$priceMin = $priceMin !== false && $priceMin !== null ? max(0, (float) $priceMin) : 0.0;
$priceMax = $priceMax !== false && $priceMax !== null ? max(0, (float) $priceMax) : 2000.0;
if ($priceMin > $priceMax) {
    [$priceMin, $priceMax] = [$priceMax, $priceMin];
}

$sortOptions = [
    'recent' => 'p.date_ajout DESC, p.id_produit DESC',
    'prix-croissant' => 'prix_actuel ASC, p.nom_produit ASC',
    'prix-decroissant' => 'prix_actuel DESC, p.nom_produit ASC',
    'nom' => 'p.nom_produit ASC',
];
$orderBy = $sortOptions[$sort] ?? $sortOptions['recent'];

$promoExpr = "COALESCE((SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
    THEN GREATEST(0, p.prix * (1 - pr.valeur_reduction / 100))
    ELSE GREATEST(0, p.prix - pr.valeur_reduction) END)
    FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
    WHERE pp.id_produit = p.id_produit AND pr.active = 1
      AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()), p.prix)";

$where = ["p.statut = 'actif'"];
$parameters = [];
if ($search !== '') {
    $where[] = '(p.nom_produit LIKE ? OR p.description LIKE ? OR c.nom_categorie LIKE ?)';
    $like = '%' . $search . '%';
    $parameters[] = $like;
    $parameters[] = $like;
    $parameters[] = $like;
}
if ($selectedCategories) {
    $placeholders = implode(',', array_fill(0, count($selectedCategories), '?'));
    $where[] = "p.id_categorie IN ($placeholders)";
    foreach ($selectedCategories as $selectedCategory) {
        $parameters[] = $selectedCategory;
    }
}

$query = "SELECT p.id_produit, p.nom_produit, p.slug, p.prix, p.produit_populaire, p.date_ajout,
                 $promoExpr AS prix_actuel,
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
          HAVING prix_actuel >= ? AND prix_actuel <= ?
          ORDER BY $orderBy";
$parameters[] = $priceMin;
$parameters[] = $priceMax;

$pageSize = 12;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page !== false && $page !== null ? max(1, (int) $page) : 1;

$countQuery = "SELECT COUNT(*) FROM (
                 SELECT p.id_produit, $promoExpr AS prix_actuel
                 FROM products p
                 JOIN categories c ON c.id_categorie = p.id_categorie
                 WHERE " . implode(' AND ', $where) . "
                 HAVING prix_actuel >= ? AND prix_actuel <= ?
               ) AS filtered_products";
$countStatement = $pdo->prepare($countQuery);
$countParameters = $parameters;
$countStatement->execute($countParameters);
$totalProducts = (int) $countStatement->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$query .= " LIMIT ? OFFSET ?";
$parameters[] = $pageSize;
$parameters[] = $offset;
$statement = $pdo->prepare($query);
$statement->execute($parameters);
$products = $statement->fetchAll();

$firstOrderStatement = $pdo->prepare(
    "SELECT valeur_reduction, active
     FROM promotions
     WHERE nom_promotion = 'Première commande'
     LIMIT 1"
);
$firstOrderStatement->execute();
$firstOrderPromotion = $firstOrderStatement->fetch();
$firstOrderDiscount = $firstOrderPromotion
    ? ((int) $firstOrderPromotion['active'] === 1 ? (float) $firstOrderPromotion['valeur_reduction'] : null)
    : 20.0;

require __DIR__ . '/../includes/header.php';
?>
<section class="shop-hero">
    <div class="container">
        <div class="shop-hero-inner">
            <div class="shop-hero-flower shop-hero-flower-left" aria-hidden="true"></div>
            <div class="shop-hero-copy">
                <span class="shop-hero-kicker">Collection ROVÉLIA</span>
                <h1>Boutique</h1>
                <p>Découvrez notre collection raffinée et trouvez ce qui vous fait briller</p>
                <a class="btn-hero" href="#catalogue">Explorer la boutique <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="shop-hero-flower shop-hero-flower-right" aria-hidden="true"></div>
        </div>

        <?php if ($firstOrderDiscount !== null): ?>
            <div class="shop-promo-banner" aria-label="Offre de bienvenue">
                <div class="shop-promo-gift" aria-hidden="true"><i class="bi bi-gift"></i></div>
                <div class="shop-promo-copy">
                    <p>-<?= h(rtrim(rtrim(number_format($firstOrderDiscount, 2, '.', ''), '0'), '.')) ?>% sur votre première commande</p>
                </div>
                <a class="shop-promo-button" href="#catalogue">Profiter de l'offre <i class="bi bi-arrow-right"></i></a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="shop-catalog" id="catalogue">
    <div class="container">
        <nav class="shop-breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= h(app_url('index.php')) ?>"><i class="bi bi-house-door"></i></a>
            <span>/</span>
            <span>Boutique</span>
        </nav>

        <div class="shop-layout">
            <aside class="shop-sidebar" id="shopFilters" aria-label="Filtres boutique">
                <div class="shop-filter-overlay" data-filter-close></div>
                <form class="shop-filters shop-filter-sheet" method="get">
                    <?php if ($search !== ''): ?>
                        <input type="hidden" name="q" value="<?= h($search) ?>">
                    <?php endif; ?>
                    <div class="shop-filter-head">
                        <div>
                            <h2><i class="bi bi-sliders"></i> Filtrer par</h2>
                            <p class="shop-filter-head-sub">Affinez votre sélection</p>
                        </div>
                        <button type="button" class="shop-filter-close" data-filter-close aria-label="Fermer les filtres"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="shop-filter-body">
                        <div class="shop-filter-block">
                            <div class="shop-filter-title">Catégories</div>
                            <div class="shop-filter-options">
                                <?php foreach ($categories as $category): ?>
                                    <?php $id = (int) $category['id_categorie']; ?>
                                    <label class="shop-check">
                                        <span class="shop-check-left">
                                            <input type="checkbox" name="categorie[]" value="<?= $id ?>" <?= in_array($id, $selectedCategories, true) ? 'checked' : '' ?>>
                                            <span><?= h($category['nom_categorie']) ?></span>
                                        </span>
                                        <span class="shop-check-count">(<?= (int) $category['total'] ?>)</span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="shop-filter-block">
                            <div class="shop-filter-title">Prix</div>
                            <div class="shop-price-inputs">
                                <label class="shop-price-field">
                                    <span>Min</span>
                                    <input class="form-control" type="number" name="prix_min" id="prix_min" min="0" max="2000" step="1" value="<?= h((string) (int) $priceMin) ?>" aria-label="Prix minimum">
                                </label>
                                <label class="shop-price-field">
                                    <span>Max</span>
                                    <input class="form-control" type="number" name="prix_max" id="prix_max" min="0" max="2000" step="1" value="<?= h((string) (int) $priceMax) ?>" aria-label="Prix maximum">
                                </label>
                            </div>
                            <div class="shop-price-slider">
                                <div class="shop-price-track"></div>
                                <input type="range" min="0" max="2000" step="10" value="<?= (int) $priceMin ?>" class="shop-range shop-range-min" aria-label="Curseur prix minimum">
                                <input type="range" min="0" max="2000" step="10" value="<?= (int) $priceMax ?>" class="shop-range shop-range-max" aria-label="Curseur prix maximum">
                            </div>
                            <div class="shop-price-labels"><span class="shop-price-min-label"><?= (int) $priceMin ?> DH</span><span class="shop-price-max-label"><?= (int) $priceMax ?> DH</span></div>
                        </div>

                        <div class="shop-filter-block">
                            <div class="shop-filter-title">Trier par</div>
                            <select class="form-select" name="tri">
                                <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                                <option value="prix-croissant" <?= $sort === 'prix-croissant' ? 'selected' : '' ?>>Prix croissant</option>
                                <option value="prix-decroissant" <?= $sort === 'prix-decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
                                <option value="nom" <?= $sort === 'nom' ? 'selected' : '' ?>>Nom</option>
                            </select>
                        </div>
                    </div>

                    <div class="shop-filter-footer">
                        <a class="shop-filter-reset" href="<?= h(app_url('pages/boutique.php')) ?>">Réinitialiser</a>
                        <button class="shop-filter-apply" type="submit">Appliquer</button>
                    </div>
                </form>
            </aside>

            <div class="shop-results">
                <div class="shop-results-head">
                    <div>
                        <h2>Nos Produits</h2>
                    </div>
                    <button type="button" class="shop-mobile-filter-btn" data-filter-open>
                        <i class="bi bi-sliders"></i> Filtrer
                    </button>
                </div>

                <?php if (!$products): ?>
                    <div class="empty-state">Aucun produit ne correspond à votre recherche.</div>
                <?php else: ?>
                    <div class="shop-grid">
                        <?php foreach ($products as $product): ?>
                            <?php
                            $current = (float) $product['prix_actuel'];
                            $original = (float) $product['prix'];
                            $onSale = $current < $original;
                            $discount = $onSale ? (int) round((1 - ($current / max($original, 0.01))) * 100) : 0;
                            $isNew = strtotime((string) $product['date_ajout']) >= strtotime('-45 days');
                            $badge = $onSale ? 'En promo' : ($isNew ? 'Nouveau' : ((int) $product['produit_populaire'] === 1 ? 'Meilleure vente' : ''));
                            ?>
                            <article class="shop-card">
                                <div class="shop-card-media">
                                    <?php if ($badge !== ''): ?>
                                        <span class="shop-badge <?= $onSale ? 'is-promo' : '' ?>"><?= h($badge) ?></span>
                                    <?php endif; ?>
                                    <a href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>" class="shop-card-image">
                                        <?php if ($product['image']): ?>
                                            <img src="<?= h(asset_url($product['image'])) ?>" alt="<?= h($product['nom_produit']) ?>">
                                        <?php else: ?>
                                            <span class="product-placeholder">ROVELIA</span>
                                        <?php endif; ?>
                                    </a>
                                </div>
                                <div class="shop-card-body">
                                    <h3><a href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($product['slug']))) ?>"><?= h($product['nom_produit']) ?></a></h3>
                                    <div class="shop-price-row">
                                        <span class="shop-price"><?= money($current) ?></span>
                                        <?php if ($onSale): ?>
                                            <span class="shop-old-price"><?= money($original) ?></span>
                                            <span class="shop-discount">-<?= $discount ?>%</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($product['default_variant_id'])): ?>
                                        <form action="<?= h(app_url('actions/actions.php')) ?>" method="post">
                                            <input type="hidden" name="action" value="add_to_cart">
                                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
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
                        <?php endforeach; ?>
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <?php
                        $paginationQuery = $_GET;
                        unset($paginationQuery['page']);
                        $baseQuery = http_build_query($paginationQuery);
                        $pageUrl = static function (int $targetPage) use ($baseQuery): string {
                            $queryString = $baseQuery;
                            $queryString .= ($queryString !== '' ? '&' : '') . 'page=' . $targetPage;
                            return app_url('pages/boutique.php' . ($queryString !== '' ? '?' . $queryString : ''));
                        };
                        ?>
                        <nav class="shop-pagination" aria-label="Pagination">
                            <?php if ($page > 1): ?>
                                <a href="<?= h($pageUrl($page - 1)) ?>" aria-label="Page précédente"><i class="bi bi-chevron-left"></i></a>
                            <?php else: ?>
                                <span class="is-disabled"><i class="bi bi-chevron-left"></i></span>
                            <?php endif; ?>
                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <?php if ($pageNumber === $page): ?>
                                    <span class="is-active" aria-current="page"><?= $pageNumber ?></span>
                                <?php else: ?>
                                    <a href="<?= h($pageUrl($pageNumber)) ?>"><?= $pageNumber ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="<?= h($pageUrl($page + 1)) ?>" aria-label="Page suivante"><i class="bi bi-chevron-right"></i></a>
                            <?php else: ?>
                                <span class="is-disabled"><i class="bi bi-chevron-right"></i></span>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
