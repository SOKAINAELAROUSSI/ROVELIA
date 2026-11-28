<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $name = trim((string) ($_POST['nom_categorie'] ?? ''));
            $image = trim((string) ($_POST['image'] ?? ''));
            $active = isset($_POST['actif']) ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 100) {
                throw new RuntimeException('Le nom de la catégorie est obligatoire.');
            }

            if (
                isset($_FILES['image_upload']) &&
                is_array($_FILES['image_upload']) &&
                ($_FILES['image_upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ) {
                $upload = $_FILES['image_upload'];
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Impossible de téléverser l’image.');
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
                $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extensions[$mime])) {
                    throw new RuntimeException('Formats acceptés : JPG, PNG ou WebP.');
                }
                $uploadDirectory = dirname(__DIR__) . '/assets/images/categories';
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Impossible de créer le dossier des catégories.');
                }
                $filename = 'categorie-' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
                if (!move_uploaded_file($upload['tmp_name'], $uploadDirectory . '/' . $filename)) {
                    throw new RuntimeException('Impossible d’enregistrer l’image.');
                }
                $image = 'assets/images/categories/' . $filename;
            }

            $statement = $pdo->prepare(
                'INSERT INTO categories (nom_categorie, image, actif) VALUES (?, NULLIF(?, ""), ?)'
            );
            $statement->execute([$name, $image, $active]);
            set_flash('success', 'La catégorie a été ajoutée.');
        } elseif ($action === 'save') {
            $categoryId = filter_input(INPUT_POST, 'id_categorie', FILTER_VALIDATE_INT);
            $name = trim((string) ($_POST['nom_categorie'] ?? ''));
            $image = trim((string) ($_POST['image'] ?? ''));
            $active = isset($_POST['actif']) ? 1 : 0;

            if (!$categoryId || $name === '' || mb_strlen($name) > 100) {
                throw new RuntimeException('Le nom de la catégorie est obligatoire.');
            }

            $statement = $pdo->prepare(
                'SELECT id_categorie, image FROM categories WHERE id_categorie = ? LIMIT 1'
            );
            $statement->execute([$categoryId]);
            $category = $statement->fetch();
            if (!$category) {
                throw new RuntimeException('Catégorie introuvable.');
            }

            if (
                isset($_FILES['image_upload']) &&
                is_array($_FILES['image_upload']) &&
                ($_FILES['image_upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ) {
                $upload = $_FILES['image_upload'];
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Impossible de téléverser l’image.');
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image_upload']['tmp_name']);
                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                if (!isset($extensions[$mime])) {
                    throw new RuntimeException('Formats acceptés : JPG, PNG ou WebP.');
                }

                $uploadDirectory = dirname(__DIR__) . '/assets/images/categories';
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Impossible de créer le dossier des catégories.');
                }

                $extension = $extensions[$mime];
                $filename = 'categorie-' . $categoryId . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
                $destination = $uploadDirectory . '/' . $filename;
                if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                    throw new RuntimeException('Impossible d’enregistrer l’image.');
                }
                $image = 'assets/images/categories/' . $filename;
            } elseif ($image !== '') {
                if (
                    !filter_var($image, FILTER_VALIDATE_URL) &&
                    !preg_match('~^assets/images/categories/[a-zA-Z0-9._/-]+$~', $image)
                ) {
                    throw new RuntimeException('L’image doit être une URL ou un chemin du dossier assets/images/categories.');
                }
            }

            if ($image === '') {
                $image = $category['image'];
            }

            $statement = $pdo->prepare(
                'UPDATE categories SET nom_categorie = ?, image = ?, actif = ? WHERE id_categorie = ?'
            );
            $statement->execute([$name, $image ?: null, $active, $categoryId]);
            set_flash('success', 'La catégorie a été enregistrée.');
        } elseif ($action === 'delete') {
            $categoryId = filter_input(INPUT_POST, 'id_categorie', FILTER_VALIDATE_INT);
            if (!$categoryId) {
                throw new RuntimeException('Catégorie introuvable.');
            }
            $statement = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id_categorie = ?');
            $statement->execute([$categoryId]);
            if ((int) $statement->fetchColumn() > 0) {
                throw new RuntimeException('Cette catégorie contient des produits. Modifiez ou déplacez-les avant la suppression.');
            }
            $statement = $pdo->prepare('DELETE FROM categories WHERE id_categorie = ?');
            $statement->execute([$categoryId]);
            set_flash('success', 'La catégorie a été supprimée.');
        }
    } catch (Throwable $exception) {
        if (!$exception instanceof RuntimeException) {
            error_log('ROVELIA category admin failed: ' . $exception->getMessage());
            set_flash('error', 'Impossible d’enregistrer la catégorie.');
        } else {
            set_flash('error', $exception->getMessage());
        }
    }

    redirect('admin/categories.php');
}

$categories = $pdo->query(
    'SELECT c.id_categorie, c.nom_categorie, c.description, c.image, c.actif,
     (SELECT COUNT(*) FROM products p WHERE p.id_categorie = c.id_categorie) AS produits
     FROM categories c ORDER BY c.nom_categorie'
)->fetchAll();

$pageTitle = 'Catégories | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main"><section class="dashboard-content admin-page-content">
    <div>
        <div class="admin-categories-header">
            <h1>Catégories</h1>
            <p>Gérez les catégories de produits de votre boutique</p>
        </div>
        <div class="admin-category-add">
            <h2><i class="bi bi-plus-circle"></i> Ajouter une catégorie</h2>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="admin-category-add-grid">
                    <div>
                        <label class="form-label" for="new_category_name">Nom</label>
                        <input class="form-control" id="new_category_name" name="nom_categorie" maxlength="100" placeholder="Ex: Nouveaux arrivages" required>
                    </div>
                    <div>
                        <label class="form-label" for="new_category_image">Image</label>
                        <input class="form-control" id="new_category_image" name="image_upload" type="file" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <button class="btn-rovelia" type="submit"><i class="bi bi-plus-lg"></i> Ajouter</button>
                </div>
            </form>
        </div>
        <div class="admin-categories-grid">
            <?php foreach ($categories as $category): ?>
                <article class="admin-category-card">
                    <div class="admin-category-media">
                        <?php if (!empty($category['image'])): ?>
                            <img src="<?= h(asset_url((string) $category['image'])) ?>" alt="<?= h($category['nom_categorie']) ?>">
                        <?php else: ?>
                            <span class="admin-category-placeholder"><i class="bi bi-image"></i></span>
                        <?php endif; ?>
                    </div>
                    <div class="admin-category-body">
                        <h2><?= h($category['nom_categorie']) ?></h2>
                        <p><?= (int) $category['produits'] ?> produit<?= (int) $category['produits'] > 1 ? 's' : '' ?></p>
                        <div class="admin-category-actions">
                            <span class="admin-category-status <?= (int) $category['actif'] === 1 ? 'is-active' : 'is-inactive' ?>">
                                <?= (int) $category['actif'] === 1 ? 'Active' : 'Inactive' ?>
                            </span>
                            <a class="admin-category-modify" href="#category-edit-<?= (int) $category['id_categorie'] ?>"><i class="bi bi-pencil"></i> Modifier</a>
                            <form method="post" onsubmit="return confirm('Supprimer cette catégorie ?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_categorie" value="<?= (int) $category['id_categorie'] ?>">
                                <button class="admin-category-delete" type="submit"><i class="bi bi-trash"></i> Supprimer</button>
                            </form>
                        </div>
                    </div>
                    <form class="admin-category-edit" id="category-edit-<?= (int) $category['id_categorie'] ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id_categorie" value="<?= (int) $category['id_categorie'] ?>">
                        <div class="admin-category-field">
                            <label class="form-label" for="nom_<?= (int) $category['id_categorie'] ?>">Nom</label>
                            <input class="form-control" id="nom_<?= (int) $category['id_categorie'] ?>" name="nom_categorie" maxlength="100" value="<?= h($category['nom_categorie']) ?>" required>
                        </div>
                        <div class="admin-category-field">
                            <label class="form-label" for="upload_<?= (int) $category['id_categorie'] ?>">Changer l’image</label>
                            <input class="form-control" id="upload_<?= (int) $category['id_categorie'] ?>" name="image_upload" type="file" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="admin-category-footer">
                            <div class="form-check">
                                <input class="form-check-input" id="active_<?= (int) $category['id_categorie'] ?>" name="actif" type="checkbox" <?= (int) $category['actif'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="active_<?= (int) $category['id_categorie'] ?>">Catégorie active</label>
                            </div>
                            <button class="btn-rovelia" type="submit">Enregistrer</button>
                        </div>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</div></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
