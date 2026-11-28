<?php
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Votre panier | ROVELIA';
$items = cart_items();
$subtotal = array_sum(array_map(
    static fn(array $item): float => (float) $item['prix_actuel'] * (int) $item['quantite'],
    $items
));
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading"><div class="container"><span class="eyebrow">Votre sélection</span><h1>Mon panier</h1></div></section>
<section class="section">
    <div class="container">
        <?php if (!$items): ?>
            <div class="empty-state"><p>Votre panier est encore vide.</p><a class="btn-rovelia" href="<?= h(app_url('pages/boutique.php')) ?>">Découvrir la boutique</a></div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <?php foreach ($items as $item): ?>
                        <div class="cart-row">
                            <?php if ($item['image']): ?><img src="<?= h(asset_url($item['image'])) ?>" alt="<?= h($item['nom_produit']) ?>"><?php else: ?><div class="cart-placeholder">ROVELIA</div><?php endif; ?>
                            <div>
                                <a class="serif fs-5" href="<?= h(app_url('pages/produit.php?slug=' . rawurlencode($item['slug']))) ?>"><?= h($item['nom_produit']) ?></a>
                                <div class="small text-secondary"><?= h(implode(' · ', array_filter([$item['nom_taille'], $item['nom_couleur']])) ?: 'Option standard') ?></div>
                                <div class="product-price"><?= money($item['prix_actuel']) ?></div>
                            </div>
                            <form class="cart-quantity" method="post" action="<?= h(app_url('actions/actions.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_cart">
                                <input type="hidden" name="id_ligne" value="<?= (int) $item['id_ligne_panier'] ?>">
                                <label class="visually-hidden" for="qty-<?= (int) $item['id_ligne_panier'] ?>">Quantité</label>
                                <input class="form-control" id="qty-<?= (int) $item['id_ligne_panier'] ?>" name="quantite" type="number" min="1" max="<?= (int) $item['stock'] ?>" value="<?= (int) $item['quantite'] ?>" onchange="this.form.submit()">
                            </form>
                            <strong class="cart-line-total"><?= money((float) $item['prix_actuel'] * (int) $item['quantite']) ?></strong>
                            <form class="cart-remove" method="post" action="<?= h(app_url('actions/actions.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove_from_cart">
                                <input type="hidden" name="id_ligne" value="<?= (int) $item['id_ligne_panier'] ?>">
                                <button class="cart-remove-button" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Retirer</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    <a class="btn-outline-rovelia mt-4" href="<?= h(app_url('pages/boutique.php')) ?>">← Continuer mes achats</a>
                </div>
                <div class="col-lg-4">
                    <div class="summary-panel">
                        <h2 class="h4 serif mb-4">Résumé de la commande</h2>
                        <div class="d-flex justify-content-between mb-3"><span>Sous-total</span><strong><?= money($subtotal) ?></strong></div>
                        <div class="d-flex justify-content-between mb-4"><span>Livraison</span><span>Calculée à l'étape suivante</span></div>
                        <a class="btn-rovelia text-center w-100" href="<?= h(app_url('pages/checkout.php')) ?>">Passer la commande</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
