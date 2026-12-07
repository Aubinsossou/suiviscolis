<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Tester les e-mails avec MailDev

MailDev capture les messages localement : il ne les remet pas aux destinataires réels. Après `npm install`, lancer `npm run maildev` et ouvrir http://127.0.0.1:1180. Dans le fichier `.env` local, utiliser `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1125`, `MAIL_SCHEME=null`, `MAIL_USERNAME=null`, `MAIL_PASSWORD=null` et une adresse d’expéditeur de test, puis exécuter `php artisan config:clear`.

Depuis l’administration, calculez le trajet, renseignez l’adresse e-mail du destinataire et cochez « Envoyer un e-mail » avant de démarrer la tournée. Sans cette case, aucun message n’est envoyé. Un statut accepté signifie que le serveur SMTP a accepté le message, pas que la livraison réelle a eu lieu. En cas de résultat inconnu, vérifiez MailDev avant de réessayer pour éviter les doublons. Pour l’envoi réel, un fournisseur tel que Resend, un domaine vérifié et une configuration adaptée sont nécessaires.

## Utilisation et exploitation

Exécuter `php artisan migrate` après installation ou mise à jour. Dans l’administration, créer les comptes d’équipe et attribuer les colis aux livreurs. L’espace livreur est accessible à `/livreur/connexion` ; l’espace employé à `/equipe/connexion`. Le suivi est accessible avec le numéro de suivi. Un code postal de livraison doit être enregistré pour vérifier les demandes de modification ; celles-ci doivent être examinées avant traitement ; le code de confirmation à six chiffres est généré dans l’administration et doit être transmis au destinataire par un moyen sûr. La preuve de livraison enregistre la confirmation par code, sans signature ni vérification d’identité.

La commande `php artisan arkonago:backup` crée une copie locale cohérente d’une base SQLite dans `storage/app/private/backups`. Elle ne configure ni sauvegarde automatique ni copie hors site : conserver une copie chiffrée hors serveur, prévoir sa rotation et tester la restauration avant la mise en production. La commande ne prend pas en charge les autres moteurs de base de données.

Le diagnostic dans l’administration contrôle l’accès à la base et affiche la configuration de messagerie ; il ne prouve pas la délivrabilité des messages ni la disponibilité publique du site. Avant exploitation réelle, configurer l’hébergement et `APP_URL`, les services e-mail, la surveillance externe, les sauvegardes hors site, les pages légales et les mesures de sécurité adaptées.

## Demandes d’expédition et tarifs

Les clients connectés peuvent préparer une demande depuis `/expedier`. Le prix est calculé côté serveur, revu avant confirmation et recalculé si la grille change. La confirmation ne prélève aucun paiement et ne garantit pas la prise en charge. L’équipe examine la demande dans `/admin/expeditions` et peut ensuite créer un colis et son numéro de suivi.

Pour installer les tarifs provisoires Allemagne, exécuter `php artisan db:seed --class=ShippingRateSeeder`. Les tarifs initiaux s’appliquent uniquement aux expéditions DE → DE. Les limites initiales sont de 5 kg et 60 × 40 × 40 cm pour 6,99 € TTC, puis de 20 kg et 100 × 60 × 60 cm pour 10,99 € TTC. Le tarif applicable le moins cher est retenu. Ces paramètres doivent être vérifiés puis peuvent être modifiés dans l’administration avant exploitation ; aucun tarif n’est configuré pour les autres pays.

## Resend par HTTPS

Après vérification du domaine dans Resend et création d’une clé API, renseigner dans le fichier `.env` local ou les secrets du serveur `MAIL_MAILER=resend`, `RESEND_API_KEY` et `MAIL_FROM_ADDRESS=kontakt@arkonago.de`. Ce transport utilise l’API HTTPS de Resend. Installer les dépendances du projet avec `composer install --no-dev --optimize-autoloader` lors du déploiement. Ne pas ajouter la clé au dépôt Git. Exécuter `php artisan config:clear` après modification. Pour revenir à MailDev, utiliser la configuration SMTP locale décrite ci-dessus. Une adresse d’envoi ne crée pas une boîte de réception. Tester la réception réelle avant mise en service.
## Préparation de la mise en production

- Déployer uniquement depuis une version testée et exécuter `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, puis `php artisan config:cache` et `php artisan route:cache` selon la procédure de déploiement.
- Sur le serveur, fournir `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://arkonago.de`, `SEO_SITE_URL=https://arkonago.de`, `SESSION_SECURE_COOKIE=true` et une clé `APP_KEY` propre à l’environnement. Ne jamais publier `.env` ou les clés. Conserver une sauvegarde sécurisée de `APP_KEY` : les codes actifs chiffrés en dépendent.
- Configurer HTTPS, les sauvegardes chiffrées hors serveur avec test de restauration, les permissions du stockage et les tâches système requises ; limiter l’accès à l’administration et surveiller le service.
- Vérifier arkonago.de chez Resend avant d’activer les e-mails de production. Configurer `MAIL_MAILER=resend`, `RESEND_API_KEY`, l’expéditeur et `DELIVERY_ADMIN_EMAIL` dans les secrets du serveur. Vérifier séparément que la boîte administrative peut recevoir les messages. Tester l’envoi, la réception et les PDF sur de vraies boîtes autorisées.
- Les politiques allemandes sont issues d’une traduction automatique et nécessitent une relecture linguistique et juridique par une personne qualifiée avant publication. Compléter les informations et conditions réellement applicables. Les pages juridiques restent actuellement en `noindex`.
- La position et les itinéraires du service actuel utilisent des estimations et ne constituent pas un suivi GPS réel. Les transporteurs tiers ne sont pas connectés par API. Ne pas les présenter comme tels. Le paiement est enregistré manuellement et les tarifs sont à valider ; la confirmation de livraison utilise un code communiqué manuellement.
- Vérifier avec l’entreprise les horaires et modalités réels du dépôt de Malchow avant d’orienter des clients. Tester un envoi complet, y compris la notification, la remise et la restauration des sauvegardes, avant ouverture au public.

## Création d’un trajet et corbeille

Dans l’administration, renseigner l’adresse complète, calculer l’itinéraire, vérifier la carte et ajuster le temps de trajet. Les délais en jours ouvrés restent distincts du temps de trajet. L’e-mail est envoyé uniquement si la case est cochée ; le démarrage est enregistré même si son envoi ne peut pas être confirmé. Le devis de trajet expire après 30 minutes et doit être recalculé après modification de l’adresse. Geoapify doit être configuré.

Un administrateur peut placer un colis et son trajet en corbeille : ils disparaissent du suivi public et peuvent être restaurés avec leur numéro et leur historique. Les enregistrements associés restent en base ; il ne s’agit pas d’un effacement définitif. Lors du déploiement exécuter `php artisan migrate --force` avant d’utiliser ces fonctions.
