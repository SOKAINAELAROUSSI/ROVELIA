<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

verify_csrf();
$action = (string) ($_POST['action'] ?? '');

if ($action === 'add_to_cart') {
    $variantId = filter_input(INPUT_POST, 'id_variante', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantite', FILTER_VALIDATE_INT);
    if (!$variantId || !$quantity || $quantity < 1 || $quantity > 99) {
        set_flash('error', 'Veuillez sélectionner une option et une quantité valides.');
        redirect('pages/boutique.php');
    }

    $statement = $pdo->prepare(
        "SELECT pv.id_variante, pv.stock,
                COALESCE(pv.prix_specifique, p.prix) AS prix_base,
                COALESCE((SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
                    THEN GREATEST(0, COALESCE(pv.prix_specifique, p.prix) * (1 - pr.valeur_reduction / 100))
                    ELSE GREATEST(0, COALESCE(pv.prix_specifique, p.prix) - pr.valeur_reduction) END)
                    FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
                    WHERE pp.id_produit = p.id_produit AND pr.active = 1
                      AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()),
                    COALESCE(pv.prix_specifique, p.prix)) AS prix
         FROM product_variants pv JOIN products p ON p.id_produit = pv.id_produit
         WHERE pv.id_variante = ? AND pv.id_produit = ? AND pv.actif = 1 AND p.statut = 'actif'"
    );
    $statement->execute([$variantId, (int) ($_POST['id_produit'] ?? 0)]);
    $variant = $statement->fetch();
    if (!$variant || $quantity > (int) $variant['stock']) {
        set_flash('error', 'Cette quantité n’est plus disponible en stock.');
        redirect('pages/boutique.php');
    }

    $cartId = current_cart_id();
    $statement = $pdo->prepare('SELECT quantite FROM cart_items WHERE id_panier = ? AND id_variante = ?');
    $statement->execute([$cartId, $variantId]);
    $existingQuantity = (int) ($statement->fetchColumn() ?: 0);
    if ($existingQuantity + $quantity > (int) $variant['stock']) {
        set_flash('error', 'La quantité demandée dépasse le stock disponible.');
        redirect('pages/panier.php');
    }

    $statement = $pdo->prepare(
        'INSERT INTO cart_items (id_panier, id_variante, quantite, prix_ajoute)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE quantite = quantite + VALUES(quantite), prix_ajoute = VALUES(prix_ajoute)'
    );
    $statement->execute([$cartId, $variantId, $quantity, $variant['prix']]);
    set_flash('success', 'Le produit a été ajouté à votre panier.');
    redirect('pages/panier.php');
}

if ($action === 'update_cart' || $action === 'remove_from_cart') {
    $lineId = filter_input(INPUT_POST, 'id_ligne', FILTER_VALIDATE_INT);
    $cartId = current_cart_id(false);
    if (!$lineId || !$cartId) {
        set_flash('error', 'Cette ligne de panier est introuvable.');
        redirect('pages/panier.php');
    }

    if ($action === 'remove_from_cart') {
        $statement = $pdo->prepare('DELETE FROM cart_items WHERE id_ligne_panier = ? AND id_panier = ?');
        $statement->execute([$lineId, $cartId]);
        set_flash('success', 'Le produit a été retiré du panier.');
        redirect('pages/panier.php');
    }

    $quantity = filter_input(INPUT_POST, 'quantite', FILTER_VALIDATE_INT);
    $statement = $pdo->prepare(
        'SELECT ci.id_variante, pv.stock FROM cart_items ci
         JOIN product_variants pv ON pv.id_variante = ci.id_variante
         WHERE ci.id_ligne_panier = ? AND ci.id_panier = ?'
    );
    $statement->execute([$lineId, $cartId]);
    $line = $statement->fetch();
    if (!$line || !$quantity || $quantity < 1 || $quantity > (int) $line['stock']) {
        set_flash('error', 'La quantité indiquée n’est pas disponible.');
        redirect('pages/panier.php');
    }

    $statement = $pdo->prepare('UPDATE cart_items SET quantite = ? WHERE id_ligne_panier = ? AND id_panier = ?');
    $statement->execute([$quantity, $lineId, $cartId]);
    set_flash('success', 'Votre panier a été mis à jour.');
    redirect('pages/panier.php');
}

if ($action === 'place_order') {
    $cartId = current_cart_id(false);
    $name = trim((string) ($_POST['nom_client'] ?? ''));
    $phone = trim((string) ($_POST['telephone'] ?? ''));
    $cityId = filter_input(INPUT_POST, 'id_ville', FILTER_VALIDATE_INT);
    $address = trim((string) ($_POST['adresse_complete'] ?? ''));
    $extra = trim((string) ($_POST['informations_complementaires'] ?? ''));
    if (!$cartId || $name === '' || mb_strlen($name) > 150 || $address === '' || mb_strlen($address) > 2000 ||
        !preg_match('/^[0-9+().\s-]{6,20}$/', $phone) || !$cityId || mb_strlen($extra) > 2000) {
        set_flash('error', 'Vérifiez les coordonnées et le contenu du panier.');
        redirect('pages/checkout.php');
    }

    try {
        $pdo->beginTransaction();
        $cityStatement = $pdo->prepare('SELECT id_ville, nom_ville, frais_livraison FROM cities WHERE id_ville = ? AND active = 1 FOR UPDATE');
        $cityStatement->execute([$cityId]);
        $city = $cityStatement->fetch();
        if (!$city) {
            throw new RuntimeException('La ville choisie n’est pas desservie.');
        }

        $itemsStatement = $pdo->prepare(
            "SELECT ci.id_variante, ci.quantite, p.id_produit, p.nom_produit,
                    COALESCE((SELECT MIN(CASE WHEN pr.type_reduction = 'pourcentage'
                        THEN GREATEST(0, COALESCE(pv.prix_specifique, p.prix) * (1 - pr.valeur_reduction / 100))
                        ELSE GREATEST(0, COALESCE(pv.prix_specifique, p.prix) - pr.valeur_reduction) END)
                        FROM product_promotions pp JOIN promotions pr ON pr.id_promotion = pp.id_promotion
                        WHERE pp.id_produit = p.id_produit AND pr.active = 1
                          AND pr.date_debut <= NOW() AND pr.date_fin >= NOW()),
                        COALESCE(pv.prix_specifique, p.prix)) AS prix,
                    pv.reference, pv.stock, pv.id_taille, pv.id_couleur,
                    s.nom_taille, c.nom_couleur
             FROM cart_items ci
             JOIN product_variants pv ON pv.id_variante = ci.id_variante
             JOIN products p ON p.id_produit = pv.id_produit
             LEFT JOIN sizes s ON s.id_taille = pv.id_taille
             LEFT JOIN colors c ON c.id_couleur = pv.id_couleur
             WHERE ci.id_panier = ? AND pv.actif = 1 AND p.statut = 'actif'
             ORDER BY ci.id_variante FOR UPDATE"
        );
        $itemsStatement->execute([$cartId]);
        $items = $itemsStatement->fetchAll();
        if (!$items) {
            throw new RuntimeException('Votre panier ne contient aucun produit disponible.');
        }

        $subtotal = 0.0;
        $discountTotal = 0.0;
        foreach ($items as $item) {
            if ((int) $item['quantite'] > (int) $item['stock']) {
                throw new RuntimeException('Le stock de « ' . $item['nom_produit'] . ' » a changé. Mettez votre panier à jour.');
            }
            $subtotal += (float) $item['prix'] * (int) $item['quantite'];
            $discountTotal += ((float) $item['prix_base'] - (float) $item['prix']) * (int) $item['quantite'];
        }
        $shipping = (float) $city['frais_livraison'];
        $total = $subtotal + $shipping;
        $orderNumber = 'RV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $orderStatement = $pdo->prepare(
            "INSERT INTO orders
             (numero_commande, id_ville, nom_client, telephone, ville_snapshot, adresse_complete,
              informations_complementaires, sous_total, reduction_totale, frais_livraison, total_commande)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $orderStatement->execute([
            $orderNumber, $city['id_ville'], $name, $phone, $city['nom_ville'],
            $address, $extra !== '' ? $extra : null, $subtotal, $discountTotal, $shipping, $total,
        ]);
        $orderId = (int) $pdo->lastInsertId();
        $lineStatement = $pdo->prepare(
            'INSERT INTO order_items
             (id_commande, id_produit, id_variante, nom_produit_snapshot, reference_snapshot,
              taille_snapshot, couleur_snapshot, prix_unitaire, quantite, sous_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stockStatement = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id_variante = ? AND stock >= ?');
        foreach ($items as $item) {
            $lineTotal = (float) $item['prix'] * (int) $item['quantite'];
            $lineStatement->execute([
                $orderId, $item['id_produit'], $item['id_variante'], $item['nom_produit'],
                $item['reference'], $item['nom_taille'], $item['nom_couleur'],
                $item['prix'], $item['quantite'], $lineTotal,
            ]);
            $stockStatement->execute([$item['quantite'], $item['id_variante'], $item['quantite']]);
            if ($stockStatement->rowCount() !== 1) {
                throw new RuntimeException('Le stock vient de changer. Veuillez réessayer.');
            }
        }

        $pdo->prepare('DELETE FROM cart_items WHERE id_panier = ?')->execute([$cartId]);
        $pdo->prepare("UPDATE carts SET statut = 'converti' WHERE id_panier = ?")->execute([$cartId]);
        $pdo->commit();
        set_flash('success', 'Votre commande ' . $orderNumber . ' a bien été enregistrée.');
        redirect('pages/checkout.php?commande=' . rawurlencode($orderNumber));
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (!$exception instanceof RuntimeException) {
            error_log('ROVELIA order creation failed: ' . $exception->getMessage());
            set_flash('error', 'Une erreur est survenue pendant la création de votre commande. Réessayez.');
        } else {
            set_flash('error', $exception->getMessage());
        }
        redirect('pages/checkout.php');
    }
}

if ($action === 'contact') {
    $name = trim((string) ($_POST['nom'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($email) > 150 || $message === '' || mb_strlen($message) > 3000) {
        set_flash('error', 'Vérifiez votre nom, votre adresse e-mail et votre message.');
        redirect('pages/contact.php');
    }

    try {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS contact_messages (
                id_message INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                lu BOOLEAN DEFAULT FALSE,
                date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_contact_message_read (lu),
                INDEX idx_contact_message_date (date_envoi)
            ) ENGINE=InnoDB'
        );
        $statement = $pdo->prepare(
            'INSERT INTO contact_messages (nom, email, message) VALUES (?, ?, ?)'
        );
        $statement->execute([$name, $email, $message]);
        set_flash('success', 'Votre message a été envoyé. Merci de nous avoir contactés.');
    } catch (Throwable $exception) {
        error_log('ROVELIA contact message save failed: ' . $exception->getMessage());
        set_flash('error', 'Le message n’a pas pu être enregistré. Veuillez réessayer plus tard.');
    }
    redirect('pages/contact.php');
}

http_response_code(400);
exit('Action inconnue.');
