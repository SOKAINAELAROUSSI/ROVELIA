<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $cityId = filter_input(INPUT_POST, 'id_ville', FILTER_VALIDATE_INT) ?: 0;
    $name = trim((string) ($_POST['nom_ville'] ?? ''));
    $fee = filter_input(INPUT_POST, 'frais_livraison', FILTER_VALIDATE_FLOAT);
    $active = isset($_POST['active']) ? 1 : 0;
    if ($action === 'save' && ($name === '' || mb_strlen($name) > 100 || $fee === false || $fee === null || $fee < 0)) {
        set_flash('error', 'Vérifiez le nom de la ville et ses frais de livraison.');
        redirect('admin/livraison.php');
    }

    try {
        if ($action === 'save') {
            if ($cityId > 0) {
                $statement = $pdo->prepare('UPDATE cities SET nom_ville = ?, frais_livraison = ?, active = ? WHERE id_ville = ?');
                $statement->execute([$name, $fee, $active, $cityId]);
            } else {
                $statement = $pdo->prepare('INSERT INTO cities (nom_ville, frais_livraison, active) VALUES (?, ?, ?)');
                $statement->execute([$name, $fee, $active]);
            }
            set_flash('success', 'Les informations de livraison ont été enregistrées.');
        } elseif ($action === 'toggle' && $cityId > 0) {
            $statement = $pdo->prepare('UPDATE cities SET active = NOT active WHERE id_ville = ?');
            $statement->execute([$cityId]);
            set_flash('success', 'La disponibilité de la ville a été modifiée.');
        }
    } catch (PDOException $exception) {
        error_log('ROVELIA city admin failed: ' . $exception->getMessage());
        set_flash('error', 'Impossible d’enregistrer la ville. Son nom est peut-être déjà utilisé.');
    }
    redirect('admin/livraison.php');
}

$editId = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT) ?: 0;
$editing = null;
if ($editId) {
    $statement = $pdo->prepare('SELECT * FROM cities WHERE id_ville = ?');
    $statement->execute([$editId]);
    $editing = $statement->fetch();
}
$cities = $pdo->query('SELECT * FROM cities ORDER BY nom_ville')->fetchAll();
$pageTitle = 'Livraison | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main"><section class="dashboard-content admin-page-content">
<div>
    <div class="d-flex justify-content-between align-items-center mb-3"><h1 class="serif">Livraison par ville</h1><a class="btn-outline-rovelia" href="<?= h(app_url('admin/dashboard.php')) ?>">← Tableau de bord</a></div>
    <div class="row g-4">
        <div class="col-lg-4"><div class="form-panel"><h2 class="h3 serif"><?= $editing ? 'Modifier une ville' : 'Ajouter une ville' ?></h2>
            <form method="post" action="<?= h(app_url('admin/livraison.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id_ville" value="<?= (int) ($editing['id_ville'] ?? 0) ?>">
                <div class="mb-3"><label class="form-label" for="nom_ville">Ville</label><input class="form-control" id="nom_ville" name="nom_ville" maxlength="100" value="<?= h($editing['nom_ville'] ?? '') ?>" required></div>
                <div class="mb-3"><label class="form-label" for="frais_livraison">Frais de livraison (DH)</label><input class="form-control" id="frais_livraison" name="frais_livraison" type="number" min="0" step="0.01" value="<?= h((string) ($editing['frais_livraison'] ?? '0')) ?>" required></div>
                <div class="form-check mb-4"><input class="form-check-input" id="active" name="active" type="checkbox" value="1" <?= !isset($editing['active']) || (int) $editing['active'] === 1 ? 'checked' : '' ?>><label class="form-check-label" for="active">Ville desservie</label></div>
                <button class="btn-rovelia" type="submit">Enregistrer</button>
                <?php if ($editing): ?><a class="btn-outline-rovelia ms-2" href="<?= h(app_url('admin/livraison.php')) ?>">Annuler</a><?php endif; ?>
            </form>
        </div></div>
        <div class="col-lg-8"><div class="form-panel"><h2 class="h3 serif">Villes configurées</h2>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Ville</th><th>Frais</th><th>État</th><th></th></tr></thead><tbody>
                <?php foreach ($cities as $city): ?><tr><td><?= h($city['nom_ville']) ?></td><td><?= money($city['frais_livraison']) ?></td><td><?= (int) $city['active'] ? 'Desservie' : 'Désactivée' ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="<?= h(app_url('admin/livraison.php?modifier=' . (int) $city['id_ville'])) ?>">Modifier</a><form class="d-inline" method="post" action="<?= h(app_url('admin/livraison.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id_ville" value="<?= (int) $city['id_ville'] ?>"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int) $city['active'] ? 'Désactiver' : 'Activer' ?></button></form></td></tr><?php endforeach; ?>
                <?php if (!$cities): ?><tr><td colspan="4" class="text-secondary">Aucune ville configurée.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div></div>
    </div>
</div></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
