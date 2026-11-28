<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'Contact | ROVELIA';
$ensureSettings = true;
ensure_site_settings();
$whatsappNumber = whatsapp_number();
$contactIntro = site_setting('contact_intro', 'Notre équipe vous répondra dès que possible.');
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading"><div class="container"><span class="eyebrow">Nous sommes à votre écoute</span><h1>Contact</h1><p class="mb-0 text-secondary">Une question sur un article ou une commande ? Écrivez-nous.</p></div></section>
<section class="section"><div class="container"><div class="row g-4 justify-content-center">
    <div class="col-lg-5"><div class="form-panel h-100">
        <h2 class="h3 serif">Parlons-en</h2>
        <p class="text-secondary"><?= h($contactIntro) ?></p>
        <?php if ($whatsappNumber !== ''): ?>
            <a class="btn-rovelia" href="<?= h(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer">Nous écrire sur WhatsApp</a>
        <?php else: ?>
            <p class="small text-secondary">Le contact WhatsApp sera disponible dès que le numéro de la boutique sera configuré.</p>
        <?php endif; ?>
    </div></div>
    <div class="col-lg-7"><div class="form-panel">
        <h2 class="h3 serif">Envoyer un message</h2>
        <form method="post" action="<?= h(app_url('actions/actions.php')) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="contact">
            <div class="mb-3"><label class="form-label" for="contact_nom">Nom</label><input class="form-control" id="contact_nom" name="nom" maxlength="100" required></div>
            <div class="mb-3"><label class="form-label" for="contact_email">E-mail</label><input class="form-control" id="contact_email" name="email" type="email" maxlength="150" required></div>
            <div class="mb-3"><label class="form-label" for="contact_message">Message</label><textarea class="form-control" id="contact_message" name="message" rows="5" maxlength="3000" required></textarea></div>
            <button class="btn-rovelia" type="submit">Envoyer le message</button>
        </form>
    </div></div>
</div></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
