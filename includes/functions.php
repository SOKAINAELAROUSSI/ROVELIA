<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (preg_match('~/(pages|admin|actions)$~', $scriptDirectory)) {
        $scriptDirectory = dirname($scriptDirectory);
    }

    $base = rtrim($scriptDirectory, '/.');
    return $base . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

function whatsapp_number(): string
{
    $number = preg_replace('/\D+/', '', site_setting('whatsapp_number')) ?: '';
    if (str_starts_with($number, '00')) {
        $number = substr($number, 2);
    } elseif (str_starts_with($number, '0')) {
        $number = '212' . substr($number, 1);
    }

    return $number;
}

function whatsapp_url(): string
{
    $number = whatsapp_number();
    $message = "Bonjour ROVELIA, je souhaite obtenir plus d'informations.";

    return $number === ''
        ? ''
        : 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals(csrf_token(), $submittedToken)) {
        http_response_code(400);
        exit('Requête invalide. Rechargez la page et réessayez.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function current_cart_id(bool $create = true): ?int
{
    global $pdo;

    $token = $_COOKIE['rovelia_cart'] ?? '';
    if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
        $statement = $pdo->prepare(
            "SELECT id_panier FROM carts WHERE guest_token = ? AND statut = 'actif'
             AND (date_expiration IS NULL OR date_expiration > NOW()) LIMIT 1"
        );
        $statement->execute([$token]);
        $cartId = $statement->fetchColumn();
        if ($cartId !== false) {
            return (int) $cartId;
        }
    }

    if (!$create) {
        return null;
    }

    $token = bin2hex(random_bytes(32));
    $statement = $pdo->prepare(
        "INSERT INTO carts (guest_token, date_expiration) VALUES (?, DATE_ADD(NOW(), INTERVAL 30 DAY))"
    );
    $statement->execute([$token]);
    setcookie('rovelia_cart', $token, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => app_url(),
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $_COOKIE['rovelia_cart'] = $token;

    return (int) $pdo->lastInsertId();
}

function cart_items(?int $cartId = null): array
{
    global $pdo;
    $cartId ??= current_cart_id(false);
    if ($cartId === null) {
        return [];
    }

    $statement = $pdo->prepare(
        "SELECT ci.id_ligne_panier, ci.id_variante, ci.quantite, ci.prix_ajoute,
                p.id_produit, p.nom_produit, p.slug, pv.reference, pv.stock,
                COALESCE((
                    SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
                        THEN GREATEST(0, COALESCE(pv.prix_specifique, p.prix) * (1 - pr.valeur_reduction / 100))
                        ELSE GREATEST(0, COALESCE(pv.prix_specifique, p.prix) - pr.valeur_reduction) END)
                    FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
                    WHERE pp.id_produit = p.id_produit AND pr.active = 1
                      AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()
                ), COALESCE(pv.prix_specifique, p.prix, ci.prix_ajoute)) AS prix_actuel,
                s.nom_taille, c.nom_couleur,
                (SELECT chemin_image FROM product_images pi
                 WHERE pi.id_produit = p.id_produit
                 ORDER BY pi.image_principale DESC, pi.ordre_affichage ASC, pi.id_image ASC LIMIT 1) AS image
         FROM cart_items ci
         JOIN product_variants pv ON pv.id_variante = ci.id_variante
         JOIN products p ON p.id_produit = pv.id_produit
         LEFT JOIN sizes s ON s.id_taille = pv.id_taille
         LEFT JOIN colors c ON c.id_couleur = pv.id_couleur
         WHERE ci.id_panier = ? AND pv.actif = 1 AND p.statut = 'actif'
         ORDER BY ci.date_ajout DESC"
    );
    $statement->execute([$cartId]);
    return $statement->fetchAll();
}

function cart_count(): int
{
    $count = 0;
    foreach (cart_items() as $item) {
        $count += (int) $item['quantite'];
    }
    return $count;
}

function money(float|string $amount): string
{
    return number_format((float) $amount, 2, ',', ' ') . ' DH';
}

function asset_url(?string $path): string
{
    if ($path === null || $path === '') {
        return '';
    }

    return preg_match('~^https?://~i', $path) ? $path : app_url($path);
}

function ensure_site_settings(): void
{
    global $pdo;
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS site_settings (
            cle VARCHAR(100) PRIMARY KEY,
            valeur TEXT NULL,
            date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );

    $defaults = [
        'country' => 'Maroc',
        'contact_email' => 'contact@rovelia.ma',
        'whatsapp_number' => '',
        'instagram_url' => '',
        'facebook_url' => '',
        'tiktok_url' => '',
        'footer_tagline' => 'Une sélection pensée pour votre style, chaque jour.',
        'delivery_text' => 'Livraison rapide partout au Maroc',
        'logo_url' => 'assets/images/rovelia-logo.png',
        'contact_intro' => 'Notre équipe vous répondra dès que possible.',
        'announcement_offer' => '',
        'phone_number' => '',
        'whatsapp_message' => 'Bonjour ROVELIA, je souhaite obtenir plus d’informations.',
    ];
    $insert = $pdo->prepare(
        'INSERT IGNORE INTO site_settings (cle, valeur) VALUES (?, ?)'
    );
    foreach ($defaults as $key => $value) {
        $insert->execute([$key, $value]);
    }
}

function site_setting(string $key, string $default = ''): string
{
    global $pdo;
    ensure_site_settings();
    $statement = $pdo->prepare('SELECT valeur FROM site_settings WHERE cle = ? LIMIT 1');
    $statement->execute([$key]);
    $value = $statement->fetchColumn();
    return $value === false || $value === null ? $default : (string) $value;
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        set_flash('error', 'Connectez-vous pour accéder à l’administration.');
        redirect('admin/index.php');
    }
}
