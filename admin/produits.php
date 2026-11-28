<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $productId = filter_input(INPUT_POST, 'id_produit', FILTER_VALIDATE_INT) ?: 0;
    $uploadedImagePaths = [];
    try {
        if ($action === 'add_size') {
            $name = trim((string) ($_POST['new_size'] ?? ''));
            if ($name === '' || mb_strlen($name) > 50) {
                throw new RuntimeException('Indiquez une taille valide.');
            }
            $statement = $pdo->prepare(
                'INSERT IGNORE INTO sizes (nom_taille, actif) VALUES (?, 1)'
            );
            $statement->execute([$name]);
            set_flash('success', 'La taille a été ajoutée à la liste.');
        } elseif ($action === 'add_color') {
            $name = trim((string) ($_POST['new_color'] ?? ''));
            $hex = strtoupper(trim((string) ($_POST['code_hex'] ?? '')));
            if ($name === '' || mb_strlen($name) > 80) {
                throw new RuntimeException('Indiquez une couleur valide.');
            }
            if ($hex !== '' && !preg_match('/^#[0-9A-F]{6}$/', $hex)) {
                throw new RuntimeException('Le code couleur doit être au format #RRGGBB.');
            }
            $statement = $pdo->prepare(
                'INSERT IGNORE INTO colors (nom_couleur, code_hex, actif) VALUES (?, NULLIF(?, ""), 1)'
            );
            $statement->execute([$name, $hex]);
            set_flash('success', 'La couleur a été ajoutée à la liste.');
        } elseif ($action === 'remove_size') {
            $sizeId = filter_input(INPUT_POST, 'id_taille', FILTER_VALIDATE_INT);
            if (!$sizeId) {
                throw new RuntimeException('Taille introuvable.');
            }
            $statement = $pdo->prepare('UPDATE sizes SET actif = 0 WHERE id_taille = ?');
            $statement->execute([$sizeId]);
            set_flash('success', 'La taille a été supprimée de la liste.');
        } elseif ($action === 'remove_color') {
            $colorId = filter_input(INPUT_POST, 'id_couleur', FILTER_VALIDATE_INT);
            if (!$colorId) {
                throw new RuntimeException('Couleur introuvable.');
            }
            $statement = $pdo->prepare('UPDATE colors SET actif = 0 WHERE id_couleur = ?');
            $statement->execute([$colorId]);
            set_flash('success', 'La couleur a été supprimée de la liste.');
        } elseif ($action === 'save_variant' && $productId > 0) {
            $sizeIds = array_values(array_filter(array_map('intval', (array) ($_POST['id_tailles'] ?? []))));
            $colorIds = array_values(array_filter(array_map('intval', (array) ($_POST['id_couleurs'] ?? []))));
            $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
            if ($stock === false || $stock === null || $stock < 0) {
                throw new RuntimeException('Le stock doit être un nombre positif ou nul.');
            }
            $statement = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id_produit = ?');
            $statement->execute([$productId]);
            if (!(int) $statement->fetchColumn()) {
                throw new RuntimeException('Produit introuvable.');
            }
            if (!$sizeIds) {
                $sizeIds = [null];
            }
            if (!$colorIds) {
                $colorIds = [null];
            }

            $check = $pdo->prepare(
                'SELECT id_variante FROM product_variants
                 WHERE id_produit = ? AND id_taille <=> ? AND id_couleur <=> ? LIMIT 1'
            );
            $insert = $pdo->prepare(
                'INSERT INTO product_variants (id_produit, id_taille, id_couleur, reference, stock)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $added = 0;
            foreach ($sizeIds as $sizeId) {
                foreach ($colorIds as $colorId) {
                    $check->execute([$productId, $sizeId, $colorId]);
                    if ($check->fetchColumn() !== false) {
                        continue;
                    }
                    $insert->execute([
                        $productId,
                        $sizeId,
                        $colorId,
                        'RV-' . strtoupper(bin2hex(random_bytes(5))),
                        $stock,
                    ]);
                    $added++;
                }
            }
            set_flash('success', $added > 0
                ? $added . ' variante(s) ajoutée(s).'
                : 'Ces variantes existent déjà.');
        } elseif ($action === 'disable_variant' && $productId > 0) {
            $variantId = filter_input(INPUT_POST, 'id_variante', FILTER_VALIDATE_INT);
            $statement = $pdo->prepare("UPDATE product_variants SET actif = 0 WHERE id_variante = ? AND id_produit = ?");
            $statement->execute([$variantId, $productId]);
            set_flash('success', 'La variante a été désactivée.');
        } elseif ($action === 'delete' && $productId > 0) {
            $pdo->beginTransaction();
            $statement = $pdo->prepare('DELETE ci FROM cart_items ci JOIN product_variants pv ON pv.id_variante = ci.id_variante WHERE pv.id_produit = ?');
            $statement->execute([$productId]);
            $statement = $pdo->prepare('DELETE FROM products WHERE id_produit = ?');
            $statement->execute([$productId]);
            $pdo->commit();
            set_flash('success', 'Le produit a été supprimé. Les détails des commandes passées sont conservés.');
        } elseif ($action === 'save') {
            $name = trim((string) ($_POST['nom_produit'] ?? ''));
            $categoryId = filter_input(INPUT_POST, 'id_categorie', FILTER_VALIDATE_INT);
            $price = filter_input(INPUT_POST, 'prix', FILTER_VALIDATE_FLOAT);
            $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
            $sizeIds = array_values(array_filter(array_map('intval', (array) ($_POST['id_tailles'] ?? []))));
            $colorIds = array_values(array_filter(array_map('intval', (array) ($_POST['id_couleurs'] ?? []))));
            $description = trim((string) ($_POST['description'] ?? ''));
            $image = trim((string) ($_POST['image'] ?? ''));
            $status = (string) ($_POST['statut'] ?? 'brouillon');
            $imageUploads = [];
            if (!$sizeIds) {
                $legacySizeId = filter_input(INPUT_POST, 'id_taille', FILTER_VALIDATE_INT);
                $sizeIds = $legacySizeId ? [$legacySizeId] : [null];
            }
            if (!$colorIds) {
                $legacyColorId = filter_input(INPUT_POST, 'id_couleur', FILTER_VALIDATE_INT);
                $colorIds = $legacyColorId ? [$legacyColorId] : [null];
            }

            if ($image !== '') {
                if (mb_strlen($image) > 255 || (
                    !filter_var($image, FILTER_VALIDATE_URL) &&
                    !preg_match('~^assets/images/produits/[a-zA-Z0-9._-]+$~', $image)
                )) {
                    throw new RuntimeException('L’image doit être une URL ou un chemin du dossier assets/images/produits.');
                }
                $imageUploads[] = ['path' => $image, 'legacy' => true];
            }

            if (isset($_FILES['image_upload']) && is_array($_FILES['image_upload'])) {
                $uploads = $_FILES['image_upload'];
                $uploadCount = is_array($uploads['name'] ?? null) ? count($uploads['name']) : 1;
                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                for ($index = 0; $index < $uploadCount; $index++) {
                    $error = is_array($uploads['error'] ?? null)
                        ? ($uploads['error'][$index] ?? UPLOAD_ERR_NO_FILE)
                        : ($uploads['error'] ?? UPLOAD_ERR_NO_FILE);
                    if ($error === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ($error !== UPLOAD_ERR_OK) {
                        throw new RuntimeException('Impossible de téléverser une des images.');
                    }
                    $temporaryPath = is_array($uploads['tmp_name'] ?? null)
                        ? ($uploads['tmp_name'][$index] ?? '')
                        : ($uploads['tmp_name'] ?? '');
                    if (!is_string($temporaryPath) || $temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
                        throw new RuntimeException('Impossible de lire une des images téléchargées.');
                    }
                    $mime = $fileInfo->file($temporaryPath);
                    if (!isset($extensions[$mime])) {
                        throw new RuntimeException('Formats d’image acceptés : JPG, PNG ou WebP.');
                    }
                    $imageUploads[] = [
                        'temporary_path' => $temporaryPath,
                        'extension' => $extensions[$mime],
                    ];
                }
            }

            if (
                $name === '' || mb_strlen($name) > 200 || !$categoryId || $price === false || $price === null || $price < 0 ||
                $stock === false || $stock === null || $stock < 0 || !in_array($status, ['brouillon', 'actif', 'inactif'], true) ||
                mb_strlen($description) > 5000
            ) {
                throw new RuntimeException('Vérifiez les champs du produit et de son stock.');
            }
            $categoryCheck = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id_categorie = ? AND actif = 1');
            $categoryCheck->execute([$categoryId]);
            if (!(int) $categoryCheck->fetchColumn()) {
                throw new RuntimeException('Choisissez une catégorie active.');
            }

            foreach ($imageUploads as $index => &$imageUpload) {
                if (!empty($imageUpload['legacy'])) {
                    continue;
                }
                $uploadDirectory = dirname(__DIR__) . '/assets/images/produits';
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Impossible de créer le dossier des images.');
                }
                $filename = 'produit-' . bin2hex(random_bytes(6)) . '.' . $imageUpload['extension'];
                $destination = $uploadDirectory . '/' . $filename;
                if (!move_uploaded_file($imageUpload['temporary_path'], $destination)) {
                    throw new RuntimeException('Impossible d’enregistrer une des images téléchargées.');
                }
                $imageUpload['path'] = 'assets/images/produits/' . $filename;
                $uploadedImagePaths[] = $destination;
            }
            unset($imageUpload);

            $pdo->beginTransaction();
            $slug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
            $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $slug), '-'));
            $slug = ($slug !== '' ? $slug : 'produit') . '-' . bin2hex(random_bytes(3));
            $sizesEnabled = count(array_filter($sizeIds, static fn($id) => $id !== null)) > 0 ? 1 : 0;
            $colorsEnabled = count(array_filter($colorIds, static fn($id) => $id !== null)) > 0 ? 1 : 0;

            if ($productId > 0) {
                $statement = $pdo->prepare(
                    'UPDATE products SET id_categorie = ?, nom_produit = ?, description = ?, prix = ?,
                     utilise_tailles = ?, utilise_couleurs = ?, statut = ? WHERE id_produit = ?'
                );
                $statement->execute([$categoryId, $name, $description, $price, $sizesEnabled, $colorsEnabled, $status, $productId]);
                $variantCheck = $pdo->prepare(
                    'SELECT id_variante FROM product_variants
                     WHERE id_produit = ? AND id_taille <=> ? AND id_couleur <=> ? LIMIT 1'
                );
                $variantInsert = $pdo->prepare(
                    'INSERT INTO product_variants (id_produit, id_taille, id_couleur, reference, stock)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($sizeIds as $sizeId) {
                    foreach ($colorIds as $colorId) {
                        $variantCheck->execute([$productId, $sizeId, $colorId]);
                        $variantId = $variantCheck->fetchColumn();
                        if ($variantId !== false) {
                            $statement = $pdo->prepare(
                                'UPDATE product_variants SET stock = ?, actif = 1 WHERE id_variante = ?'
                            );
                            $statement->execute([$stock, $variantId]);
                        } else {
                            $variantInsert->execute([
                                $productId,
                                $sizeId,
                                $colorId,
                                'RV-' . strtoupper(bin2hex(random_bytes(5))),
                                $stock,
                            ]);
                        }
                    }
                }
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO products (id_categorie, nom_produit, slug, description, prix, utilise_tailles, utilise_couleurs, statut)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([$categoryId, $name, $slug, $description, $price, $sizesEnabled, $colorsEnabled, $status]);
                $productId = (int) $pdo->lastInsertId();
                $variantInsert = $pdo->prepare(
                    'INSERT INTO product_variants (id_produit, id_taille, id_couleur, reference, stock)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($sizeIds as $sizeId) {
                    foreach ($colorIds as $colorId) {
                        $variantInsert->execute([
                            $productId,
                            $sizeId,
                            $colorId,
                            'RV-' . strtoupper(bin2hex(random_bytes(5))),
                            $stock,
                        ]);
                    }
                }
            }
            if ($imageUploads) {
                $imageCountStatement = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE id_produit = ?');
                $imageCountStatement->execute([$productId]);
                $hasImages = (int) $imageCountStatement->fetchColumn() > 0;
                $nextOrderStatement = $pdo->prepare('SELECT COALESCE(MAX(ordre_affichage), -1) + 1 FROM product_images WHERE id_produit = ?');
                $nextOrderStatement->execute([$productId]);
                $nextOrder = (int) $nextOrderStatement->fetchColumn();
                $imageStatement = $pdo->prepare(
                    'INSERT INTO product_images (id_produit, chemin_image, image_principale, ordre_affichage)
                     VALUES (?, ?, ?, ?)'
                );
                foreach ($imageUploads as $index => $imageUpload) {
                    $imageStatement->execute([
                        $productId,
                        $imageUpload['path'],
                        $hasImages || $index > 0 ? 0 : 1,
                        $nextOrder + $index,
                    ]);
                }
            }
            $pdo->commit();
            set_flash('success', 'Le produit a été enregistré.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($uploadedImagePaths as $uploadedImagePath) {
            if (is_file($uploadedImagePath)) {
                unlink($uploadedImagePath);
            }
        }
        if (!$exception instanceof RuntimeException) {
            error_log('ROVELIA product admin failed: ' . $exception->getMessage());
            set_flash('error', 'Impossible d’enregistrer le produit. Vérifiez qu’aucune commande ne bloque sa suppression.');
        } else {
            set_flash('error', $exception->getMessage());
        }
    }
    redirect('admin/produits.php');
}

$editId = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT) ?: 0;
$editing = null;
if ($editId > 0) {
    $statement = $pdo->prepare(
        'SELECT p.*, pv.stock, pv.id_taille, pv.id_couleur,
         (SELECT chemin_image FROM product_images pi WHERE pi.id_produit = p.id_produit ORDER BY pi.image_principale DESC, pi.id_image LIMIT 1) AS image
         FROM products p LEFT JOIN product_variants pv ON pv.id_produit = p.id_produit
         WHERE p.id_produit = ? ORDER BY pv.id_variante LIMIT 1'
    );
    $statement->execute([$editId]);
    $editing = $statement->fetch();
}
$categories = $pdo->query('SELECT id_categorie, nom_categorie FROM categories WHERE actif = 1 ORDER BY nom_categorie')->fetchAll();
$sizes = $pdo->query('SELECT id_taille, nom_taille FROM sizes WHERE actif = 1 ORDER BY id_taille')->fetchAll();
$colors = $pdo->query('SELECT id_couleur, nom_couleur, code_hex FROM colors WHERE actif = 1 ORDER BY nom_couleur')->fetchAll();
$sizeOptions = [];
foreach ($sizes as $size) {
    $name = trim((string) ($size['nom_taille'] ?? ''));
    if ($name !== '' && !preg_match('/^(?:[A-Z]:\\\\|Array$)/i', $name)) {
        $sizeOptions[] = [
            'id' => (int) $size['id_taille'],
            'name' => $name,
        ];
    }
}
$colorOptions = [];
$colorHexFallback = [
    'noir' => '#000000',
    'blanc' => '#FFFFFF',
    'rouge' => '#C62828',
    'rose' => '#D7A7B1',
    'bordeaux' => '#72253B',
    'beige' => '#F5F5DC',
    'marron' => '#795548',
    'gris' => '#808080',
    'bleu' => '#1E63A8',
    'vert' => '#4B7F52',
];
foreach ($colors as $color) {
    $rawNames = (string) ($color['nom_couleur'] ?? '');
    $names = preg_split('/[,;]/', $rawNames) ?: [$rawNames];
    foreach ($names as $name) {
        $name = trim($name);
        if ($name === '' || preg_match('/^(?:[A-Z]:\\\\|Array$)/i', $name)) {
            continue;
        }
        $hex = strtoupper(trim((string) ($color['code_hex'] ?? '')));
        if (!preg_match('/^#[0-9A-F]{6}$/', $hex)) {
            $hex = $colorHexFallback[mb_strtolower($name)] ?? '#CCCCCC';
        }
        $colorOptions[] = [
            'id' => (int) $color['id_couleur'],
            'name' => $name,
            'hex' => $hex,
        ];
    }
}
$productsPerPage = 10;
$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = $currentPage !== false && $currentPage !== null ? max(1, (int) $currentPage) : 1;
$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $productsPerPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $productsPerPage;

$productsStatement = $pdo->prepare(
   'SELECT p.id_produit, p.nom_produit, p.statut, p.prix, c.nom_categorie,
    COALESCE(SUM(CASE WHEN pv.actif = 1 THEN pv.stock ELSE 0 END), 0) AS stock,
    (SELECT pi.chemin_image FROM product_images pi
     WHERE pi.id_produit = p.id_produit
     ORDER BY pi.image_principale DESC, pi.ordre_affichage ASC, pi.id_image ASC LIMIT 1) AS image
     FROM products p JOIN categories c ON c.id_categorie = p.id_categorie
     LEFT JOIN product_variants pv ON pv.id_produit = p.id_produit
     GROUP BY p.id_produit ORDER BY p.date_ajout DESC
     LIMIT ? OFFSET ?'
);
$productsStatement->bindValue(1, $productsPerPage, PDO::PARAM_INT);
$productsStatement->bindValue(2, $offset, PDO::PARAM_INT);
$productsStatement->execute();
$products = $productsStatement->fetchAll();
$productStats = [
   'total' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
   'active' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE statut = 'actif'")->fetchColumn(),
   'draft' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE statut = 'brouillon'")->fetchColumn(),
   'out' => (int) $pdo->query('SELECT COUNT(*) FROM product_variants WHERE actif = 1 AND stock = 0')->fetchColumn(),
];
$variants = [];
$editingImages = [];
if ($editing) {
    $variantStatement = $pdo->prepare(
        'SELECT pv.id_variante, pv.id_taille, pv.id_couleur, pv.reference, pv.stock, pv.actif, s.nom_taille, c.nom_couleur
         FROM product_variants pv
         LEFT JOIN sizes s ON s.id_taille = pv.id_taille
         LEFT JOIN colors c ON c.id_couleur = pv.id_couleur
         WHERE pv.id_produit = ? ORDER BY pv.id_variante'
    );
    $variantStatement->execute([$editing['id_produit']]);
    $variants = $variantStatement->fetchAll();
    $imageStatement = $pdo->prepare(
        'SELECT chemin_image FROM product_images
         WHERE id_produit = ? ORDER BY image_principale DESC, ordre_affichage, id_image'
    );
    $imageStatement->execute([$editing['id_produit']]);
    $editingImages = $imageStatement->fetchAll();
}
$editingSizeIds = [];
$editingColorIds = [];
if ($editing) {
    foreach ($variants as $variant) {
        if (!empty($variant['id_taille'])) {
            $editingSizeIds[(int) $variant['id_taille']] = true;
        }
        if (!empty($variant['id_couleur'])) {
            $editingColorIds[(int) $variant['id_couleur']] = true;
        }
    }
}
$pageTitle = 'Produits | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main"><section class="dashboard-content admin-page-content">
    <div>
        <div class="form-panel admin-product-form" id="product-form">
            <h2><?= $editing ? 'Modifier le produit' : 'Ajouter un produit' ?></h2>
            <form method="post" action="<?= h(app_url('admin/produits.php')) ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id_produit" value="<?= (int) ($editing['id_produit'] ?? 0) ?>">
                <div class="admin-product-grid">
                    <div class="admin-field">
                        <label class="form-label" for="nom_produit">Nom du produit</label>
                        <input class="form-control" id="nom_produit" name="nom_produit" maxlength="200" value="<?= h($editing['nom_produit'] ?? '') ?>" placeholder="Ex: Robe lin naturelle" required>
                    </div>
                    <div class="admin-field">
                        <label class="form-label" for="id_categorie">Catégorie</label>
                        <select class="form-select" id="id_categorie" name="id_categorie" required>
                                <option value="">Choisir</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_categorie'] ?>" <?= (int) ($editing['id_categorie'] ?? 0) === (int) $category['id_categorie'] ? 'selected' : '' ?>><?= h($category['nom_categorie']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-field admin-field-full">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2" maxlength="5000" placeholder="Description du produit..."><?= h($editing['description'] ?? '') ?></textarea>
                    </div>
                    <div class="admin-field">
                        <label class="form-label" for="prix">Prix (MAD)</label>
                        <input class="form-control" id="prix" name="prix" type="number" min="0" step="0.01" value="<?= h((string) ($editing['prix'] ?? '')) ?>" placeholder="89,90" required>
                    </div>
                    <div class="admin-field">
                        <label class="form-label" for="stock">Stock</label>
                        <input class="form-control" id="stock" name="stock" type="number" min="0" step="1" value="<?= h((string) ($editing['stock'] ?? '0')) ?>" required>
                    </div>
                    <div class="admin-field admin-size-field">
                        <div class="admin-options-heading">
                            <label class="form-label">Tailles disponibles</label>
                            <button type="button" class="admin-inline-add" onclick="document.getElementById('sizeAddDialog').showModal()">+ Ajouter</button>
                        </div>
                        <div class="admin-size-options">
                            <?php foreach ($sizeOptions as $size): ?>
                                <span class="admin-option-check">
                                    <label><input type="checkbox" name="id_tailles[]" value="<?= (int) $size['id'] ?>" <?= isset($editingSizeIds[(int) $size['id']]) ? 'checked' : '' ?>> <span><?= h($size['name']) ?></span></label>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="admin-field">
                        <div class="admin-options-heading">
                            <label class="form-label">Couleurs disponibles</label>
                            <button type="button" class="admin-inline-add" onclick="document.getElementById('colorAddDialog').showModal()">+ Ajouter</button>
                        </div>
                        <div class="admin-color-options">
                            <?php foreach ($colorOptions as $color): ?>
                                <span class="admin-color-item">
                                    <label class="admin-color-check" title="<?= h($color['name']) ?>">
                                        <input type="checkbox" name="id_couleurs[]" value="<?= (int) $color['id'] ?>" <?= isset($editingColorIds[(int) $color['id']]) ? 'checked' : '' ?>>
                                        <span class="admin-color-swatch" style="background:<?= h($color['hex']) ?>"></span>
                                        <span class="admin-color-name"><?= h($color['name']) ?></span>
                                    </label>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="admin-field">
                        <label class="form-label" for="statut">État</label>
                        <select class="form-select" id="statut" name="statut"><?php foreach (['brouillon' => 'Brouillon', 'actif' => 'Actif', 'inactif' => 'Inactif'] as $value => $label): ?><option value="<?= h($value) ?>" <?= ($editing['statut'] ?? 'actif') === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select>
                    </div>
                    <div class="admin-field admin-field-full">
                        <label class="form-label" for="image_upload">Images du produit</label>
                        <input class="form-control" id="image_upload" name="image_upload[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                        <small class="form-text text-secondary">Vous pouvez sélectionner plusieurs images. Les images déjà enregistrées seront conservées.</small>
                        <?php if ($editingImages): ?>
                            <div class="admin-product-image-previews" aria-label="Images déjà enregistrées">
                                <?php foreach ($editingImages as $image): ?>
                                    <img src="<?= h(asset_url($image['chemin_image'])) ?>" alt="Image actuelle du produit">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="admin-product-submit">
                        <?php if ($editing): ?><a class="btn-outline-rovelia" href="<?= h(app_url('admin/produits.php')) ?>">Annuler</a><?php endif; ?>
                        <button class="btn-rovelia" type="submit"><i class="bi bi-plus-lg"></i> <?= $editing ? 'Modifier le produit' : 'Ajouter le produit' ?></button>
                    </div>
                </div>
                    </form>
            <dialog class="admin-option-dialog" id="sizeAddDialog">
                <form method="post" action="<?= h(app_url('admin/produits.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_size">
                    <h3>Ajouter une taille</h3>
                    <label class="form-label" for="dialog_new_size">Taille</label>
                    <input class="form-control" id="dialog_new_size" name="new_size" maxlength="50" placeholder="Ex. XXL" required>
                    <div class="admin-dialog-actions">
                        <button type="button" class="btn btn-outline-secondary" onclick="this.closest('dialog').close()">Annuler</button>
                        <button type="submit" class="btn-rovelia">Ajouter</button>
                    </div>
                </form>
            </dialog>
            <dialog class="admin-option-dialog" id="colorAddDialog">
                <form method="post" action="<?= h(app_url('admin/produits.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_color">
                    <h3>Ajouter une couleur</h3>
                    <label class="form-label" for="dialog_new_color">Nom</label>
                    <input class="form-control mb-2" id="dialog_new_color" name="new_color" maxlength="80" placeholder="Ex. Bordeaux" required>
                    <label class="form-label" for="dialog_color_hex">Code couleur</label>
                    <input class="form-control" id="dialog_color_hex" name="code_hex" maxlength="7" placeholder="#72253B">
                    <div class="admin-dialog-actions">
                        <button type="button" class="btn btn-outline-secondary" onclick="this.closest('dialog').close()">Annuler</button>
                        <button type="submit" class="btn-rovelia">Ajouter</button>
                    </div>
                </form>
            </dialog>
        </div>
        <div class="form-panel admin-catalog-table">
            <h2>Catalogue</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>#</th><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>État</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $index => $product): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <div class="admin-catalog-product">
                                        <?php if (!empty($product['image'])): ?><img src="<?= h(asset_url($product['image'])) ?>" alt="<?= h($product['nom_produit']) ?>"><?php else: ?><span class="admin-catalog-placeholder">R</span><?php endif; ?>
                                        <div><strong><?= h($product['nom_produit']) ?></strong><small>REF-RVL-<?= str_pad((string) $product['id_produit'], 3, '0', STR_PAD_LEFT) ?></small></div>
                                    </div>
                                </td>
                                <td><?= h($product['nom_categorie']) ?></td>
                                <td><?= money($product['prix']) ?></td>
                                <td><?= (int) $product['stock'] ?></td>
                                <td><span class="admin-table-status <?= h($product['statut']) ?>"><?= h(ucfirst($product['statut'])) ?></span></td>
                                <td>
                                    <div class="admin-table-actions">
                                        <a href="<?= h(app_url('admin/produits.php?modifier=' . (int) $product['id_produit'])) ?>"><i class="bi bi-pencil-square"></i> Modifier</a>
                                        <form method="post" action="<?= h(app_url('admin/produits.php')) ?>" onsubmit="return confirm('Supprimer ce produit ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_produit" value="<?= (int) $product['id_produit'] ?>"><button type="submit"><i class="bi bi-trash"></i> Supprimer</button></form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$products): ?><tr><td colspan="7" class="text-secondary">Aucun produit.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1): ?>
                <nav class="admin-products-pagination" aria-label="Pagination des produits">
                    <?php if ($currentPage > 1): ?>
                        <a href="<?= h(app_url('admin/produits.php?page=' . ($currentPage - 1))) ?>" aria-label="Page précédente"><i class="bi bi-chevron-left"></i></a>
                    <?php else: ?>
                        <span class="is-disabled"><i class="bi bi-chevron-left"></i></span>
                    <?php endif; ?>
                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <?php if ($pageNumber === $currentPage): ?>
                            <span class="is-active" aria-current="page"><?= $pageNumber ?></span>
                        <?php else: ?>
                            <a href="<?= h(app_url('admin/produits.php?page=' . $pageNumber)) ?>"><?= $pageNumber ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= h(app_url('admin/produits.php?page=' . ($currentPage + 1))) ?>" aria-label="Page suivante"><i class="bi bi-chevron-right"></i></a>
                    <?php else: ?>
                        <span class="is-disabled"><i class="bi bi-chevron-right"></i></span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>