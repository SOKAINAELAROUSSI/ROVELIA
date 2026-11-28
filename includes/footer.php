</main>
<?php
ensure_site_settings();
$footerCountry = site_setting('country', 'Maroc');
$footerEmail = site_setting('contact_email', 'contact@rovelia.ma');
$footerTagline = site_setting('footer_tagline', 'Une sélection pensée pour votre style, chaque jour.');
$footerDelivery = site_setting('delivery_text', 'Livraison rapide partout au Maroc');
$footerInstagram = site_setting('instagram_url');
$footerFacebook = site_setting('facebook_url');
$footerTikTok = site_setting('tiktok_url');
$footerWhatsapp = whatsapp_number();
$footerPhone = preg_replace('/\D+/', '', site_setting('phone_number')) ?: '';
?>
<footer class="site-footer<?= preg_match('~/admin/~', str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '')) ? ' admin-footer' : '' ?>">
    <div class="container footer-main">
        <div class="footer-brand-col">
            <a class="brand footer-brand" href="<?= h(app_url('index.php')) ?>" aria-label="ROVELIA - Accueil">
                <img class="brand-logo brand-logo-footer" src="<?= h(asset_url(site_setting('logo_url', 'assets/images/rovelia-logo.png'))) ?>" alt="ROVELIA">
            </a>
            <p class="footer-tagline"><?= h($footerTagline) ?></p>
            <div class="footer-socials" aria-label="Réseaux sociaux">
                <?php if ($footerInstagram !== ''): ?><a href="<?= h($footerInstagram) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="footer-social"><i class="bi bi-instagram"></i></a><?php endif; ?>
                <?php if ($footerFacebook !== ''): ?><a href="<?= h($footerFacebook) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="footer-social"><i class="bi bi-facebook"></i></a><?php endif; ?>
                <?php if ($footerTikTok !== ''): ?><a href="<?= h($footerTikTok) ?>" target="_blank" rel="noopener noreferrer" aria-label="TikTok" class="footer-social"><i class="bi bi-tiktok"></i></a><?php endif; ?>
            </div>
        </div>
        <div class="footer-col">
            <h3 class="footer-title">Navigation</h3>
            <div class="footer-links">
                <a href="<?= h(app_url('index.php')) ?>"><i class="bi bi-house-door"></i><span>Accueil</span></a>
                <a href="<?= h(app_url('pages/boutique.php')) ?>"><i class="bi bi-grid"></i><span>Boutique</span></a>
                <a href="<?= h(app_url('index.php#apropos')) ?>"><i class="bi bi-info-circle"></i><span>À propos</span></a>
            </div>
        </div>
        <div class="footer-col">
            <h3 class="footer-title">Aide</h3>
            <div class="footer-links">
                <a href="<?= h(app_url('pages/contact.php')) ?>">Nous contacter</a>
            </div>
        </div>
        <div class="footer-col">
            <h3 class="footer-title">Coordonnées</h3>
            <div class="footer-contact">
                <p><i class="bi bi-geo-alt"></i> <?= h($footerCountry) ?></p>
                <?php if ($footerEmail !== ''): ?><p><i class="bi bi-envelope"></i> <?= h($footerEmail) ?></p><?php endif; ?>
                <?php if ($footerPhone !== ''): ?><p><i class="bi bi-telephone"></i> <a href="tel:+<?= h($footerPhone) ?>">+<?= h($footerPhone) ?></a></p><?php elseif ($footerWhatsapp !== ''): ?><p><i class="bi bi-whatsapp"></i> <a href="<?= h(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer">+<?= h($footerWhatsapp) ?></a></p><?php endif; ?>
                <?php if ($footerDelivery !== ''): ?><p><i class="bi bi-truck"></i> <?= h($footerDelivery) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="container footer-bottom">
        <small>© <?= date('Y') ?> ROVELIA. Tous droits réservés.</small>
    </div>
</footer>
<?php if ($footerWhatsapp !== '' && !preg_match('~/admin/~', str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''))): ?>
<a class="whatsapp-floating"
   href="<?= h(whatsapp_url()) ?>"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Contacter ROVELIA sur WhatsApp">
    <i class="bi bi-whatsapp"></i>
    <span class="whatsapp-floating-label"><strong>WhatsApp</strong><small>Discuter avec nous</small></span>
</a>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
