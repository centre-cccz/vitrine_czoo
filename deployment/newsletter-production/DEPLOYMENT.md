# Deploiement Newsletter — cPanel

## Perimetre
Ce dossier contient uniquement les fichiers Newsletter necessaires. Aucun secret, fichier Docker, sauvegarde SQL ou fichier de test ne doit etre ajoute.

## Fichiers
- `newsletter/common.php` -> `public_html/newsletter/common.php`
- `newsletter/subscribe.php` -> `public_html/newsletter/subscribe.php`
- `newsletter/confirm.php` -> `public_html/newsletter/confirm.php`
- `newsletter/unsubscribe.php` -> `public_html/newsletter/unsubscribe.php`
- `css/newsletter.css` -> `public_html/css/newsletter.css`
- `js/newsletter.js` -> `public_html/js/newsletter.js`
- `migrations/0004_newsletter_subscribers.sql` -> emplacement hors webroot, a conserver comme artefact d'exploitation

Le fichier `actualites.html` doit etre publie uniquement si sa section Newsletter est modifiee et apres comparaison avec la copie actuelle.

## Configuration attendue
`APP_ENV=production`
`APP_URL=https://ccclezoo.cd`
`DB_NAME=ccclezoo_CZoo`
`DB_USER=ccclezoo_UserCZoo`
`DB_HOST=<valeur reelle confirmees dans cPanel>`
`DB_PASS=<secret fourni a l'administrateur>`
`DB_CHARSET=utf8mb4`

Le fichier `.env` doit rester hors du document root. L'administrateur doit fournir `DB_HOST` et `DB_PASS` separément. Ne jamais publier ces valeurs.

## Prerequis
- PHP 8.1 ou plus recent avec `pdo_mysql`, `filter`, `json` et `mail()`
- MySQL ou MariaDB compatible InnoDB/utf8mb4
- HTTPS actif sur `ccclezoo.cd`
- Adresse `noreply@ccclezoo.cd` autorisee pour l'envoi
- Adresse `contact@ccclezoo.cd` active

## Permissions
Les fichiers PHP : 0644 ou la valeur recommandee par cPanel. Les dossiers : 0755. Ne pas autoriser l'ecriture publique sur les fichiers PHP, CSS, JS ou migrations.

## Sauvegarde
Avant tout transfert ou migration :
1. Exporter les fichiers cPanel concernes.
2. Faire une sauvegarde restaureable de la base.
3. Vérifier la base courante et sa taille.
4. Noter la date, l'administrateur et l'etat avant/apres.

## Migration manuelle
Appliquer `migrations/0004_newsletter_subscribers.sql` uniquement via phpMyAdmin ou CLI par l'administrateur, après sauvegarde et validation sur staging. Ne pas utiliser `CREATE TABLE` automatiquement depuis une visite Newsletter.

## Test post-transfert
1. Ouvrir `https://ccclezoo.cd/actualites.html`.
2. Verifier consentement requis, email invalide, doublons et honeypot.
3. Tester une adresse interne autorisee.
4. Confirmer le lien reçu.
5. Tester bienvenue et desinscription.
6. Contrôler les logs PHP sans secrets ni contenu personnel.

## Retour arrière
Retirer les quatre fichiers PHP Newsletter, retirer l'intégration HTML/CSS/JS si elle causait une régression, puis restaurer les fichiers sauvegardés. Restaurer la base depuis la sauvegarde uniquement si la migration ou les données doivent être restaurées par l'administrateur.

## E-mail et DNS
Ne pas modifier SPF, DKIM ou DMARC. Vérifier leur état dans cPanel avant publication. Vérifier que PHP mail passe via le MTA local autorisé.
