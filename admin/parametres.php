<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

ensure_site_settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save_site') {
            $logoUrl = '';
            if (
                isset($_FILES['logo_upload']) &&
                is_array($_FILES['logo_upload']) &&
                ($_FILES['logo_upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ) {
                $upload = $_FILES['logo_upload'];
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Impossible de téléverser le logo.');
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                if (!isset($extensions[$mime])) {
                    throw new RuntimeException('Formats du logo acceptés : JPG, PNG ou WebP.');
                }
                $uploadDirectory = dirname(__DIR__) . '/assets/images';
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Impossible de créer le dossier du logo.');
                }
                $filename = 'rovelia-logo-' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
                if (!move_uploaded_file($upload['tmp_name'], $uploadDirectory . '/' . $filename)) {
                    throw new RuntimeException('Impossible d’enregistrer le logo.');
                }
                $logoUrl = 'assets/images/' . $filename;
            }

            $settings = [
                'country' => trim((string) ($_POST['country'] ?? '')),
                'contact_email' => trim((string) ($_POST['contact_email'] ?? '')),
                'whatsapp_number' => preg_replace('/\D+/', '', (string) ($_POST['whatsapp_number'] ?? '')) ?: '',
                'instagram_url' => trim((string) ($_POST['instagram_url'] ?? '')),
                'facebook_url' => trim((string) ($_POST['facebook_url'] ?? '')),
                'tiktok_url' => trim((string) ($_POST['tiktok_url'] ?? '')),
                'footer_tagline' => trim((string) ($_POST['footer_tagline'] ?? '')),
                'delivery_text' => trim((string) ($_POST['delivery_text'] ?? '')),
                'contact_intro' => trim((string) ($_POST['contact_intro'] ?? '')),
                'logo_url' => $logoUrl !== '' ? $logoUrl : site_setting('logo_url', 'assets/images/rovelia-logo.png'),
                'announcement_offer' => trim((string) ($_POST['announcement_offer'] ?? '')),
                'phone_number' => preg_replace('/\D+/', '', (string) ($_POST['phone_number'] ?? '')) ?: '',
                'whatsapp_message' => trim((string) ($_POST['whatsapp_message'] ?? '')),
            ];

            if ($settings['contact_email'] !== '' && !filter_var($settings['contact_email'], FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Adresse e-mail de contact invalide.');
            }
            foreach (['instagram_url', 'facebook_url', 'tiktok_url'] as $key) {
                if ($settings[$key] !== '' && !filter_var($settings[$key], FILTER_VALIDATE_URL)) {
                    throw new RuntimeException('Chaque lien réseau social doit commencer par https://.');
                }
            }

            $statement = $pdo->prepare(
                'INSERT INTO site_settings (cle, valeur) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)'
            );
            foreach ($settings as $key => $value) {
                $statement->execute([$key, $value]);
            }
            set_flash('success', 'Les paramètres du site ont été enregistrés.');
        } elseif ($action === 'save_admin') {
            $name = trim((string) ($_POST['admin_name'] ?? ''));
            $email = trim((string) ($_POST['admin_email'] ?? ''));
            $email = mb_strtolower($email);
            $currentPassword = (string) ($_POST['admin_current_password'] ?? '');
            $password = (string) ($_POST['admin_password'] ?? '');
            $passwordConfirmation = (string) ($_POST['admin_password_confirmation'] ?? '');

            if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Nom ou adresse e-mail administrateur invalide.');
            }

            $adminId = (int) ($_SESSION['admin_id'] ?? 0);
            if ($adminId <= 0) {
                throw new RuntimeException('Session administrateur invalide.');
            }

            $adminCheck = $pdo->prepare(
                'SELECT mot_de_passe FROM admins WHERE id_admin = ? LIMIT 1'
            );
            $adminCheck->execute([$adminId]);
            $storedPassword = $adminCheck->fetchColumn();
            if ($storedPassword === false) {
                throw new RuntimeException('Compte administrateur introuvable.');
            }
            if ($currentPassword === '' || !password_verify($currentPassword, (string) $storedPassword)) {
                throw new RuntimeException('Le mot de passe actuel est incorrect.');
            }

            $emailCheck = $pdo->prepare(
                'SELECT id_admin FROM admins WHERE LOWER(email) = ? AND id_admin <> ? LIMIT 1'
            );
            $emailCheck->execute([$email, $adminId]);
            if ($emailCheck->fetchColumn() !== false) {
                throw new RuntimeException('Cette adresse e-mail est déjà utilisée par un autre administrateur.');
            }

            if ($password !== '') {
                if (strlen($password) < 12) {
                    throw new RuntimeException('Le nouveau mot de passe doit contenir au moins 12 caractères.');
                }
                if ($password !== $passwordConfirmation) {
                    throw new RuntimeException('La confirmation du nouveau mot de passe ne correspond pas.');
                }
                $statement = $pdo->prepare(
                    'UPDATE admins SET nom = ?, email = ?, mot_de_passe = ? WHERE id_admin = ?'
                );
                $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $adminId]);
            } else {
                $statement = $pdo->prepare(
                    'UPDATE admins SET nom = ?, email = ? WHERE id_admin = ?'
                );
                $statement->execute([$name, $email, $adminId]);
            }
            $_SESSION['admin_name'] = $name;
            set_flash('success', 'Le compte administrateur a été mis à jour.');
        }
    } catch (Throwable $exception) {
        if (!$exception instanceof RuntimeException) {
            error_log('ROVELIA settings failed: ' . $exception->getMessage());
            set_flash('error', 'Impossible d’enregistrer les paramètres.');
        } else {
            set_flash('error', $exception->getMessage());
        }
    }

    redirect('admin/parametres.php');
}

$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$adminStatement = $pdo->prepare('SELECT nom, email FROM admins WHERE id_admin = ? LIMIT 1');
$adminStatement->execute([$adminId]);
$admin = $adminStatement->fetch() ?: ['nom' => '', 'email' => ''];

$pageTitle = 'Paramètres | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main">
<section class="dashboard-content admin-page-content">
    <div class="admin-settings-header">
        <div>
            <span class="admin-page-kicker">Configuration</span>
            <h1>Paramètres</h1>
            <p>Modifiez les informations affichées sur le site.</p>
        </div>
    </div>

    <div class="admin-settings-grid">
        <div class="form-panel admin-settings-card">
            <h2>Informations du site</h2>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_site">
                <div class="admin-settings-fields">
                    <div>
                        <label class="form-label" for="logo_upload">Logo du site</label>
                        <input class="form-control" id="logo_upload" name="logo_upload" type="file" accept="image/jpeg,image/png,image/webp">
                        <div class="mt-2">
                            <img src="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>" alt="Logo actuel" style="width:72px;height:72px;object-fit:contain">
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="country">Pays / Localisation</label>
                        <input class="form-control" id="country" name="country" maxlength="100" value="<?= h(site_setting('country', 'Maroc')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="contact_email">E-mail de contact</label>
                        <input class="form-control" id="contact_email" name="contact_email" type="email" maxlength="150" value="<?= h(site_setting('contact_email', 'contact@rovelia.ma')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="whatsapp_number">Numéro WhatsApp</label>
                        <input class="form-control" id="whatsapp_number" name="whatsapp_number" maxlength="30" value="<?= h(site_setting('whatsapp_number')) ?>" placeholder="212600000000">
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="whatsapp_message">Message automatique WhatsApp</label>
                        <input class="form-control" id="whatsapp_message" name="whatsapp_message" maxlength="255" value="<?= h(site_setting('whatsapp_message', 'Bonjour ROVELIA, je souhaite obtenir plus d’informations.')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="phone_number">Numéro de téléphone</label>
                        <input class="form-control" id="phone_number" name="phone_number" maxlength="30" value="<?= h(site_setting('phone_number')) ?>" placeholder="212600000000">
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="announcement_offer">Offre promotionnelle dans la barre</label>
                        <input class="form-control" id="announcement_offer" name="announcement_offer" maxlength="150" value="<?= h(site_setting('announcement_offer')) ?>" placeholder="-20% sur votre première commande">
                    </div>
                    <div>
                        <label class="form-label" for="delivery_text">Texte de livraison</label>
                        <input class="form-control" id="delivery_text" name="delivery_text" maxlength="150" value="<?= h(site_setting('delivery_text', 'Livraison rapide partout au Maroc')) ?>">
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="footer_tagline">Description du footer</label>
                        <input class="form-control" id="footer_tagline" name="footer_tagline" maxlength="255" value="<?= h(site_setting('footer_tagline', 'Une sélection pensée pour votre style, chaque jour.')) ?>">
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="contact_intro">Texte de la page Contact</label>
                        <input class="form-control" id="contact_intro" name="contact_intro" maxlength="255" value="<?= h(site_setting('contact_intro', 'Notre équipe vous répondra dès que possible.')) ?>">
                    </div>
                </div>
                <h3 class="admin-settings-subtitle">Réseaux sociaux</h3>
                <div class="admin-settings-fields">
                    <div>
                        <label class="form-label" for="instagram_url">Instagram</label>
                        <input class="form-control" id="instagram_url" name="instagram_url" type="url" maxlength="255" value="<?= h(site_setting('instagram_url')) ?>" placeholder="https://instagram.com/rovelia">
                    </div>
                    <div>
                        <label class="form-label" for="facebook_url">Facebook</label>
                        <input class="form-control" id="facebook_url" name="facebook_url" type="url" maxlength="255" value="<?= h(site_setting('facebook_url')) ?>" placeholder="https://facebook.com/rovelia">
                    </div>
                    <div>
                        <label class="form-label" for="tiktok_url">TikTok</label>
                        <input class="form-control" id="tiktok_url" name="tiktok_url" type="url" maxlength="255" value="<?= h(site_setting('tiktok_url')) ?>" placeholder="https://tiktok.com/@rovelia">
                    </div>
                </div>
                <button class="btn-rovelia" type="submit">Enregistrer les paramètres</button>
            </form>
        </div>

        <div class="form-panel admin-settings-card">
            <h2>Compte administrateur</h2>
            <form method="post" id="adminAccountForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_admin">
                <div class="admin-settings-fields admin-settings-admin">
                    <div>
                        <label class="form-label" for="admin_name">Nom</label>
                        <input class="form-control" id="admin_name" name="admin_name" maxlength="100" value="<?= h((string) $admin['nom']) ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="admin_email">E-mail de connexion</label>
                        <input class="form-control" id="admin_email" name="admin_email" type="email" maxlength="150" value="<?= h((string) $admin['email']) ?>" required>
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="admin_current_password">Mot de passe actuel</label>
                        <div class="password-field">
                            <input class="form-control" id="admin_current_password" name="admin_current_password" type="password" autocomplete="current-password" required>
                            <button type="button" class="password-toggle" data-password-toggle="admin_current_password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="admin_password">Nouveau mot de passe</label>
                        <div class="password-field">
                            <input class="form-control" id="admin_password" name="admin_password" type="password" minlength="12" autocomplete="new-password" placeholder="Au moins 12 caractères (facultatif)">
                            <button type="button" class="password-toggle" data-password-toggle="admin_password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="admin-settings-full">
                        <label class="form-label" for="admin_password_confirmation">Confirmation du nouveau mot de passe</label>
                        <div class="password-field">
                            <input class="form-control" id="admin_password_confirmation" name="admin_password_confirmation" type="password" minlength="12" autocomplete="new-password" placeholder="Retapez le nouveau mot de passe">
                            <button type="button" class="password-toggle" data-password-toggle="admin_password_confirmation" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                </div>
                <button class="btn-rovelia" type="submit">Modifier le compte</button>
            </form>
            <script>
                (function () {
                    const form = document.getElementById('adminAccountForm');
                    if (!form) return;
                    form.addEventListener('submit', function (event) {
                        const password = form.querySelector('[name="admin_password"]').value;
                        const confirmation = form.querySelector('[name="admin_password_confirmation"]').value;
                        if (password !== '' && password !== confirmation) {
                            event.preventDefault();
                            form.querySelector('[name="admin_password_confirmation"]').setCustomValidity(
                                'Les deux mots de passe ne correspondent pas.'
                            );
                            form.reportValidity();
                        } else {
                            form.querySelector('[name="admin_password_confirmation"]').setCustomValidity('');
                        }
                    });
                }());
            </script>
        </div>
    </div>
</section>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
