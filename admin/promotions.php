<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_first_order') {
            $value = filter_input(INPUT_POST, 'premiere_commande_valeur', FILTER_VALIDATE_FLOAT);
            $active = isset($_POST['premiere_commande_active']) ? 1 : 0;
            if ($value === false || $value === null || $value <= 0 || $value > 100) {
                throw new RuntimeException('La remise de bienvenue doit être comprise entre 0,01 % et 100 %.');
            }

            $existing = $pdo->prepare(
                "SELECT id_promotion FROM promotions
                 WHERE nom_promotion = 'Première commande' LIMIT 1"
            );
            $existing->execute();
            $promotionId = $existing->fetchColumn();

            if ($promotionId !== false) {
                $statement = $pdo->prepare(
                    'UPDATE promotions
                     SET type_reduction = ?, valeur_reduction = ?, date_debut = ?, date_fin = ?, active = ?
                     WHERE id_promotion = ?'
                );
                $statement->execute([
                    'pourcentage',
                    $value,
                    '2000-01-01 00:00:00',
                    '2099-12-31 23:59:59',
                    $active,
                    (int) $promotionId,
                ]);
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO promotions
                     (nom_promotion, type_reduction, valeur_reduction, date_debut, date_fin, active)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([
                    'Première commande',
                    'pourcentage',
                    $value,
                    '2000-01-01 00:00:00',
                    '2099-12-31 23:59:59',
                    $active,
                ]);
            }
            set_flash('success', 'La remise de bienvenue a été mise à jour.');
        } elseif ($action === 'delete') {
            $promotionId = filter_input(INPUT_POST, 'id_promotion', FILTER_VALIDATE_INT);
            if (!$promotionId) {
                throw new RuntimeException('Promotion introuvable.');
            }
            $statement = $pdo->prepare('DELETE FROM promotions WHERE id_promotion = ?');
            $statement->execute([$promotionId]);
            set_flash('success', 'La promotion a été supprimée.');
        } elseif ($action === 'create') {
            $name = trim((string) ($_POST['nom_promotion'] ?? ''));
            $type = (string) ($_POST['type_reduction'] ?? '');
            $value = filter_input(INPUT_POST, 'valeur_reduction', FILTER_VALIDATE_FLOAT);
            $start = (string) ($_POST['date_debut'] ?? '');
            $end = (string) ($_POST['date_fin'] ?? '');
            $productIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['produits'] ?? [])))));
            $startDate = DateTime::createFromFormat('Y-m-d\TH:i', $start);
            $endDate = DateTime::createFromFormat('Y-m-d\TH:i', $end);
            if ($name === '' || mb_strlen($name) > 150 || !in_array($type, ['pourcentage', 'montant_fixe'], true) ||
                $value === false || $value === null || $value <= 0 || ($type === 'pourcentage' && $value > 100) ||
                !$startDate || !$endDate || $endDate <= $startDate || !$productIds) {
                throw new RuntimeException('Vérifiez le nom, la réduction, les dates et les produits concernés.');
            }
            $pdo->beginTransaction();
            $statement = $pdo->prepare(
                'INSERT INTO promotions (nom_promotion, type_reduction, valeur_reduction, date_debut, date_fin, active)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $statement->execute([$name, $type, $value, $startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')]);
            $promotionId = (int) $pdo->lastInsertId();
            $link = $pdo->prepare('INSERT INTO product_promotions (id_produit, id_promotion) VALUES (?, ?)');
            $productCheck = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id_produit = ?');
            foreach ($productIds as $productId) {
                $productCheck->execute([$productId]);
                if (!(int) $productCheck->fetchColumn()) {
                    throw new RuntimeException('Un produit sélectionné n’existe plus.');
                }
                $link->execute([$productId, $promotionId]);
            }
            $pdo->commit();
            set_flash('success', 'La promotion a été créée.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (!$exception instanceof RuntimeException) {
            error_log('ROVELIA promotion admin failed: ' . $exception->getMessage());
            set_flash('error', 'Impossible d’enregistrer la promotion.');
        } else {
            set_flash('error', $exception->getMessage());
        }
    }
    redirect('admin/promotions.php');
}

$products = $pdo->query("SELECT id_produit, nom_produit FROM products WHERE statut = 'actif' ORDER BY nom_produit")->fetchAll();
$promotions = $pdo->query(
    'SELECT p.*, (SELECT GROUP_CONCAT(pr.nom_produit ORDER BY pr.nom_produit SEPARATOR \', \')
     FROM product_promotions pp JOIN products pr ON pr.id_produit = pp.id_produit
     WHERE pp.id_promotion = p.id_promotion) AS produits
     FROM promotions p ORDER BY p.date_debut DESC'
)->fetchAll();
$firstOrderStatement = $pdo->prepare(
    "SELECT valeur_reduction, active FROM promotions
     WHERE nom_promotion = 'Première commande' LIMIT 1"
);
$firstOrderStatement->execute();
$firstOrderPromotion = $firstOrderStatement->fetch();
$firstOrderValue = $firstOrderPromotion ? (float) $firstOrderPromotion['valeur_reduction'] : 20.0;
$firstOrderActive = $firstOrderPromotion ? (int) $firstOrderPromotion['active'] === 1 : true;
$pageTitle = 'Promotions | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main"><section class="dashboard-content admin-page-content">
<div>
    <div class="d-flex justify-content-between align-items-center mb-3"><h1 class="serif">Promotions</h1><a class="btn-outline-rovelia" href="<?= h(app_url('admin/dashboard.php')) ?>">← Tableau de bord</a></div>
    <div class="row g-4">
        <div class="col-lg-12"><div class="form-panel">
            <h2 class="h3 serif">Remise affichée sur l’accueil</h2>
            <form method="post" action="<?= h(app_url('admin/promotions.php')) ?>" class="row g-3 align-items-end">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_first_order">
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label" for="premiere_commande_valeur">Pourcentage de remise</label>
                    <div class="input-group">
                        <input class="form-control" id="premiere_commande_valeur" name="premiere_commande_valeur" type="number" min="0.01" max="100" step="0.01" value="<?= h(rtrim(rtrim(number_format($firstOrderValue, 2, '.', ''), '0'), '.')) ?>" required>
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-sm-5 col-lg-4">
                    <div class="form-check mb-2">
                        <input class="form-check-input" id="premiere_commande_active" name="premiere_commande_active" type="checkbox" <?= $firstOrderActive ? 'checked' : '' ?>>
                        <label class="form-check-label" for="premiere_commande_active">Afficher cette remise sur l’accueil</label>
                    </div>
                </div>
                <div class="col-sm-3 col-lg-2">
                    <button class="btn-rovelia" type="submit">Enregistrer</button>
                </div>
            </form>
        </div></div>
        <div class="col-lg-5"><div class="form-panel"><h2 class="h3 serif">Créer une promotion</h2>
            <form method="post" action="<?= h(app_url('admin/promotions.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="create">
                <div class="mb-3"><label class="form-label" for="nom_promotion">Nom de l’offre</label><input class="form-control" id="nom_promotion" name="nom_promotion" maxlength="150" required></div>
                <div class="row g-3 mb-3">
                    <div class="col-7"><label class="form-label" for="type_reduction">Type</label><select class="form-select" id="type_reduction" name="type_reduction"><option value="pourcentage">Pourcentage</option><option value="montant_fixe">Montant fixe (DH)</option></select></div>
                    <div class="col-5"><label class="form-label" for="valeur_reduction">Valeur</label><input class="form-control" id="valeur_reduction" name="valeur_reduction" type="number" min="0.01" step="0.01" required></div>
                    <div class="col-6"><label class="form-label" for="date_debut">Début</label><input class="form-control" id="date_debut" name="date_debut" type="datetime-local" required></div>
                    <div class="col-6"><label class="form-label" for="date_fin">Fin</label><input class="form-control" id="date_fin" name="date_fin" type="datetime-local" required></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0" for="produits">Produits concernés</label>
                    <button class="btn btn-sm btn-outline-secondary" type="button" id="togglePromotionProducts">Tout sélectionner</button>
                </div>
                <div class="promotion-products-list" id="produits">
                    <?php foreach ($products as $product): ?>
                        <label class="promotion-product-check">
                            <input type="checkbox" name="produits[]" value="<?= (int) $product['id_produit'] ?>">
                            <span><?= h($product['nom_produit']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="btn-rovelia" type="submit">Créer la promotion</button>
            </form>
            <script>
                (function () {
                    const container = document.getElementById('produits');
                    const toggleButton = document.getElementById('togglePromotionProducts');
                    if (!container || !toggleButton) return;
                    const checkboxes = Array.from(container.querySelectorAll('input[type="checkbox"]'));
                    toggleButton.addEventListener('click', function () {
                        const shouldCheck = checkboxes.some((checkbox) => !checkbox.checked);
                        checkboxes.forEach((checkbox) => { checkbox.checked = shouldCheck; });
                        toggleButton.textContent = shouldCheck ? 'Tout désélectionner' : 'Tout sélectionner';
                    });
                    container.addEventListener('change', function () {
                        const allChecked = checkboxes.every((checkbox) => checkbox.checked);
                        toggleButton.textContent = allChecked ? 'Tout désélectionner' : 'Tout sélectionner';
                    });
                }());
            </script>
        </div></div>
        <div class="col-lg-7"><div class="form-panel"><h2 class="h3 serif">Offres enregistrées</h2>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Offre</th><th>Réduction</th><th>Période</th><th>État</th><th></th></tr></thead><tbody>
                <?php foreach ($promotions as $promotion): ?><tr>
                    <td><?= h($promotion['nom_promotion']) ?><div class="small text-secondary"><?= h($promotion['produits'] ?? '') ?></div></td>
                    <td><?= h($promotion['valeur_reduction']) ?><?= $promotion['type_reduction'] === 'pourcentage' ? '%' : ' DH' ?></td>
                    <td><?= h($promotion['date_debut']) ?><br><?= h($promotion['date_fin']) ?></td>
                    <td><?= (int) $promotion['active'] === 1 && strtotime($promotion['date_debut']) <= time() && strtotime($promotion['date_fin']) >= time() ? 'En cours' : 'Programmée / terminée' ?></td>
                    <td><form method="post" action="<?= h(app_url('admin/promotions.php')) ?>" onsubmit="return confirm('Supprimer cette promotion ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_promotion" value="<?= (int) $promotion['id_promotion'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button></form></td>
                </tr><?php endforeach; ?>
                <?php if (!$promotions): ?><tr><td colspan="5" class="text-secondary">Aucune promotion.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div></div>
    </div>
</div></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
