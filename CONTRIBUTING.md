# Contribuer

Merci de votre intérêt pour ce paquet !

1. Forkez le dépôt et créez une branche (`feature/ma-fonctionnalite`).
2. Installez les dépendances : `composer install`.
3. Écrivez des tests Pest pour tout changement (`tests/Feature`).
4. Vérifiez que tout passe : `composer test` et `composer lint` (`composer format` corrige le style).
5. Documentez le changement dans `CHANGELOG.md` (section « Non publié ») et, si besoin, dans `README.md`.
6. Ouvrez une Pull Request.

Conventions : commentaires de code en français, style Laravel Pint, un trait = une responsabilité,
configuration par propriétés optionnelles du modèle (jamais déclarées dans le trait, pour éviter
les conflits de composition PHP).
