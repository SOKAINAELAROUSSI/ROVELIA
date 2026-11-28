<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['admin_id'])) {
    redirect('admin/dashboard.php');
}
$pageTitle = 'Administration | ROVELIA';
$adminName = 'Administrateur';
$adminStatement = $pdo->query('SELECT nom FROM admins WHERE actif = 1 ORDER BY id_admin ASC LIMIT 1');
if ($admin = $adminStatement->fetch()) {
    $adminName = (string) $admin['nom'];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-login-page">
    <div class="admin-login-panel">
        <div class="admin-login-card">
        <a class="admin-login-brand" href="<?= h(app_url('index.php')) ?>">
            <img class="admin-login-logo" src="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>" alt="ROVELIA">
            <span><small>Administration</small></span>
        </a>
        <h1>ROVELIA Admin</h1>
        <form method="post" action="<?= h(app_url('actions/auth.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <div class="admin-login-field">
                <label class="form-label" for="email">Email</label>
                <div class="admin-login-input">
                    <input class="form-control" id="email" name="email" type="email" autocomplete="username" placeholder="exemple@email.com" required>
                </div>
            </div>
            <div class="admin-login-field">
                <label class="form-label" for="mot_de_passe">Mot de passe</label>
                <div class="admin-login-input password-field">
                    <input class="form-control" id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" placeholder="••••••••" required>
                    <button type="button" class="password-toggle" data-password-toggle="mot_de_passe" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button class="admin-login-submit" type="submit">Se connecter</button>
        </form>
        <p class="admin-login-footer">Accès réservé à l’administrateur</p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
