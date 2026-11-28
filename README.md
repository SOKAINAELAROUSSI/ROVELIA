# ROVELIA

Boutique en ligne PHP/MySQL avec panier invité, paiement à la livraison et espace d’administration.

## Installation locale (XAMPP)

1. Démarrez Apache et MySQL depuis XAMPP.
2. Dans phpMyAdmin, importez `database/database.sql`. La base `rovelia_db` et les tables seront créées avec les catégories, tailles, couleurs et villes de départ.
3. Vérifiez la connexion dans `config/database.php` (XAMPP utilise généralement `root` sans mot de passe en local) ou configurez `ROVELIA_DB_HOST`, `ROVELIA_DB_NAME`, `ROVELIA_DB_USER` et `ROVELIA_DB_PASSWORD` dans l’environnement d’Apache.
4. Créez un compte administrateur depuis PowerShell, sans placer son mot de passe dans le code :

   ```powershell
   $env:ROVELIA_ADMIN_NAME = "Votre nom"
   $env:ROVELIA_ADMIN_EMAIL = "vous@example.com"
   $env:ROVELIA_ADMIN_PASSWORD = "Choisissez-un-mot-de-passe-long"
   php database/seed.php
   ```

5. Ouvrez `http://localhost/ROVELIA/`. L’administration est accessible depuis le pied de page ou `http://localhost/ROVELIA/admin/`.

Les promotions peuvent cibler plusieurs produits. Les commandes vérifient les prix et les stocks côté serveur et enregistrent les informations de livraison et les lignes de commande comme instantanés.

## Configuration facultative

- `ROVELIA_CONTACT_EMAIL` active l’envoi du formulaire de contact (le serveur PHP doit être configuré pour envoyer des e-mails).
- Le numéro WhatsApp se configure dans Administration > Paramètres. Le lien WhatsApp utilise ce numéro et se met à jour dès qu’il est modifié; les numéros marocains saisis avec un `0` initial sont convertis au format international `212`.
# ROVELIA
# ROVELIA
