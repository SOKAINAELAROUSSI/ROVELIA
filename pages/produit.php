<?php
require_once __DIR__ . '/../includes/functions.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$statement = $pdo->prepare(
    "SELECT p.*, c.nom_categorie FROM products p
     JOIN categories c ON c.id_categorie = p.id_categorie
     WHERE p.slug = ? AND p.statut = 'actif' LIMIT 1"
);
$statement->execute([$slug]);
$product = $statement->fetch();
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Produit introuvable | ROVELIA';
    require __DIR__ . '/../includes/header.php';
    echo '<section class="section"><div class="container empty-state">Ce produit est introuvable. <a href="' . h(app_url('pages/boutique.php')) . '">Retour à la boutique</a></div></section>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$statement = $pdo->prepare(
    "SELECT pv.id_variante, pv.id_couleur, pv.reference, pv.stock, COALESCE(pv.prix_specifique, ?) AS prix_base,
            COALESCE((SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
                THEN GREATEST(0, COALESCE(pv.prix_specifique, ?) * (1 - pr.valeur_reduction / 100))
                ELSE GREATEST(0, COALESCE(pv.prix_specifique, ?) - pr.valeur_reduction) END)
                FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
                WHERE pp.id_produit = pv.id_produit AND pr.active = 1
                  AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()),
                COALESCE(pv.prix_specifique, ?)) AS prix,
            s.nom_taille, c.nom_couleur, c.code_hex
     FROM product_variants pv
     LEFT JOIN sizes s ON s.id_taille = pv.id_taille
     LEFT JOIN colors c ON c.id_couleur = pv.id_couleur
     WHERE pv.id_produit = ? AND pv.actif = 1 AND pv.stock > 0 ORDER BY s.id_taille, c.id_couleur"
);
$statement->execute([$product['prix'], $product['prix'], $product['prix'], $product['prix'], $product['id_produit']]);
$variants = $statement->fetchAll();
$availableColors = [];
foreach ($variants as $variant) {
    $colorId = (int) ($variant['id_couleur'] ?? 0);
    if ($colorId < 1 || isset($availableColors[$colorId])) {
        continue;
    }
    $hex = strtoupper(trim((string) ($variant['code_hex'] ?? '')));
    $availableColors[$colorId] = [
        'name' => (string) $variant['nom_couleur'],
        'hex' => preg_match('/^#[0-9A-F]{6}$/', $hex) ? $hex : '#CCCCCC',
    ];
}
$statement = $pdo->prepare("SELECT chemin_image FROM product_images WHERE id_produit = ? ORDER BY image_principale DESC, ordre_affichage, id_image");
$statement->execute([$product['id_produit']]);
$images = $statement->fetchAll();
$pageTitle = $product['nom_produit'] . ' | ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<section class="section product-detail-section">
    <div class="container product-detail-container">
        <div class="row g-4 align-items-start">
            <div class="col-md-6">
                <?php if (!empty($images[0]['chemin_image'])): ?>
                    <div class="detail-gallery">
                        <img class="detail-image" data-gallery-main src="<?= h(asset_url($images[0]['chemin_image'])) ?>" alt="<?= h($product['nom_produit']) ?>">
                        <?php if (count($images) > 1): ?>
                            <div class="detail-thumbnails" aria-label="Autres images du produit">
                                <?php foreach ($images as $index => $image): ?>
                                    <button class="detail-thumbnail<?= $index === 0 ? ' is-active' : '' ?>" type="button" data-gallery-image="<?= h(asset_url($image['chemin_image'])) ?>" aria-label="Afficher l’image <?= $index + 1 ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                                        <img src="<?= h(asset_url($image['chemin_image'])) ?>" alt="">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="detail-image product-placeholder">ROVELIA</div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="detail-copy">
                    <span class="product-category"><?= h($product['nom_categorie']) ?></span>
                    <h1><?= h($product['nom_produit']) ?></h1>
                    <?php
                    $startingPrice = $variants ? min(array_map(static fn(array $variant): float => (float) $variant['prix'], $variants)) : (float) $product['prix'];
                    $startingBase = $variants ? min(array_map(static fn(array $variant): float => (float) $variant['prix_base'], $variants)) : (float) $product['prix'];
                    ?>
                    <div class="detail-price"><?= money($startingPrice) ?><?php if ($startingPrice < $startingBase): ?> <del class="fs-6 text-secondary"><?= money($startingBase) ?></del><?php endif; ?></div>
                    <?php if ($product['description']): ?><p class="text-secondary mb-4"><?= nl2br(h($product['description'])) ?></p><?php endif; ?>
                    <?php if (!$variants): ?>
                        <div class="alert alert-secondary">Ce produit n'est pas disponible pour le moment.</div>
                    <?php else: ?>
                        <form method="post" action="<?= h(app_url('actions/actions.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add_to_cart">
                            <input type="hidden" name="id_produit" value="<?= (int) $product['id_produit'] ?>">
                            <?php if ($availableColors): ?>
                                <fieldset class="detail-color-picker mb-3">
                                    <legend class="form-label">Couleurs disponibles</legend>
                                    <div class="detail-color-options">
                                        <?php $firstColorId = (int) array_key_first($availableColors); ?>
                                        <?php foreach ($availableColors as $colorId => $color): ?>
                                            <button class="detail-color-choice<?= $colorId === $firstColorId ? ' is-active' : '' ?>" type="button" data-color-choice="<?= $colorId ?>" title="<?= h($color['name']) ?>" aria-label="<?= h($color['name']) ?>" aria-pressed="<?= $colorId === $firstColorId ? 'true' : 'false' ?>">
                                                <span style="background-color:<?= h($color['hex']) ?>"></span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="detail-selected-color" data-selected-color><?= h($availableColors[$firstColorId]['name']) ?></span>
                                </fieldset>
                            <?php endif; ?>
                            <div class="mb-3">
                                <label class="form-label" for="id_variante"><?= $availableColors && $product['utilise_tailles'] ? 'Choisir une taille' : 'Choisir une option' ?></label>
                                <select class="form-select" id="id_variante" name="id_variante" data-variant-select required>
                                    <?php foreach ($variants as $variant): ?>
                                        <?php
                                        $optionLabel = implode(' · ', array_filter([$variant['nom_taille'], $availableColors ? null : $variant['nom_couleur']]));
                                        if ($optionLabel === '') {
                                            $optionLabel = 'Option standard';
                                        }
                                        ?>
                                        <option value="<?= (int) $variant['id_variante'] ?>" data-color-id="<?= (int) ($variant['id_couleur'] ?? 0) ?>" <?= (int) $variant['stock'] < 1 ? 'disabled' : '' ?>>
                                                <?= h($optionLabel) ?> — <?= money($variant['prix']) ?> — <?= (int) $variant['stock'] > 0 ? 'En stock (' . (int) $variant['stock'] . ')' : 'Épuisé' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-4" style="max-width:130px">
                                <label class="form-label" for="quantite">Quantité</label>
                                <input class="form-control" id="quantite" name="quantite" type="number" min="1" value="1" required>
                            </div>
                            <button class="btn-rovelia" type="submit" <?= array_sum(array_map(static fn(array $variant): int => (int) $variant['stock'], $variants)) < 1 ? 'disabled' : '' ?>>Ajouter au panier</button>
                        </form>
                    <?php endif; ?>
                    <p class="detail-delivery-note"><i class="bi bi-truck" aria-hidden="true"></i> Paiement à la livraison <span>·</span> Livraison selon votre ville</p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
