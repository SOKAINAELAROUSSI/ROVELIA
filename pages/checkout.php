<?php
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Finaliser ma commande | ROVELIA';
$items = cart_items();
$subtotal = array_sum(array_map(
    static fn(array $item): float => (float) $item['prix_actuel'] * (int) $item['quantite'],
    $items
));
$cities = $pdo->query("SELECT id_ville, nom_ville, frais_livraison FROM cities WHERE active = 1 ORDER BY nom_ville")->fetchAll();
$orderNumber = trim((string) ($_GET['commande'] ?? ''));
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading"><div class="container"><span class="eyebrow">Dernière étape</span><h1>Finaliser ma commande</h1></div></section>
<section class="section"><div class="container">
    <?php if ($orderNumber !== ''): ?>
        <div class="empty-state">
            <span class="eyebrow">Merci pour votre confiance</span>
            <h2 class="mt-2">Votre commande est enregistrée</h2>
            <p>Votre numéro de commande : <strong><?= h($orderNumber) ?></strong></p>
            <p>Le paiement s'effectuera à la livraison.</p>
            <a class="btn-rovelia" href="<?= h(app_url('pages/boutique.php')) ?>">Continuer mes achats</a>
        </div>
    <?php elseif (!$items): ?>
        <div class="empty-state">Votre panier est vide. <a href="<?= h(app_url('pages/boutique.php')) ?>">Retourner à la boutique</a></div>
    <?php elseif (!$cities): ?>
        <div class="alert alert-warning">Aucune ville de livraison n'est configurée pour le moment.</div>
    <?php else: ?>
        <form class="row g-4" method="post" action="<?= h(app_url('actions/actions.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="place_order">
            <div class="col-lg-7">
                <div class="form-panel">
                    <h2 class="h3 serif mb-4">Coordonnées de livraison</h2>
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label" for="nom_client">Nom complet</label><input class="form-control" id="nom_client" name="nom_client" maxlength="150" autocomplete="name" required></div>
                        <div class="col-12"><label class="form-label" for="telephone">Téléphone</label><input class="form-control" id="telephone" name="telephone" type="tel" maxlength="20" autocomplete="tel" required></div>
                        <div class="col-12"><label class="form-label" for="id_ville">Ville</label>
                            <select class="form-select" id="id_ville" name="id_ville" data-subtotal="<?= h((string) $subtotal) ?>" required>
                                <option value="">Choisir une ville</option>
                                <?php foreach ($cities as $city): ?>
                                    <option value="<?= (int) $city['id_ville'] ?>" data-fee="<?= h((string) $city['frais_livraison']) ?>"><?= h($city['nom_ville']) ?> — <?= money($city['frais_livraison']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label" for="adresse_complete">Adresse complète</label><textarea class="form-control" id="adresse_complete" name="adresse_complete" rows="3" maxlength="2000" autocomplete="street-address" required></textarea></div>
                        <div class="col-12"><label class="form-label" for="informations_complementaires">Informations complémentaires <span class="text-secondary">(facultatif)</span></label><textarea class="form-control" id="informations_complementaires" name="informations_complementaires" rows="2" maxlength="2000"></textarea></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="summary-panel">
                    <h2 class="h3 serif mb-4">Votre commande</h2>
                    <?php foreach ($items as $item): ?>
                        <div class="d-flex justify-content-between gap-3 mb-3">
                            <span><?= h($item['nom_produit']) ?> × <?= (int) $item['quantite'] ?></span>
                            <strong><?= money((float) $item['prix_actuel'] * (int) $item['quantite']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-2"><span>Sous-total</span><strong><?= money($subtotal) ?></strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Livraison</span><strong id="shipping-fee">À calculer</strong></div>
                    <div class="d-flex justify-content-between fs-5 mt-3"><strong>Total</strong><strong id="order-total"><?= money($subtotal) ?></strong></div>
                    <p class="small text-secondary mt-3">Paiement à la livraison. Le stock et les prix sont vérifiés au moment de la commande.</p>
                    <button class="btn-rovelia w-100 mt-2" type="submit">Confirmer ma commande</button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
