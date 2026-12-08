# Changelog

Toutes les évolutions notables de ce paquet sont consignées ici.
Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet respecte le
[versionnage sémantique](https://semver.org/lang/fr/).

## [1.0.0] - 2026-12-08

Première version majeure. Voir [UPGRADE.md](UPGRADE.md) pour migrer depuis 0.1.

### Ajouté

- 13 nouveaux traits :
  - `SanitizesAttributes` : trim, chaînes vides → null et filtres par champ (`lower`, `squish`, `digits`...), filtres personnalisés.
  - `GeneratesUniqueToken` : jetons/codes uniques (longueur, alphabet, préfixe), `regenerateToken()`, `findByToken()`.
  - `HasSequentialReference` : références lisibles et séquentielles (`INV-2026-0001`) avec remise à zéro par période et par portée.
  - `HasPosition` : ordre manuel par groupe (`moveTo`, `moveUp`, `swapPositionWith`, `setNewOrder`...), trous refermés automatiquement.
  - `HasActiveState` : indicateur actif/inactif, portées, portée globale optionnelle avec `withInactive()` / `onlyInactive()`.
  - `HasPublication` : brouillon / programmé / publié via `published_at`.
  - `HasExpiration` : date d'expiration, portées, prolongation, `deleteExpired()`.
  - `TracksUserstamps` : `created_by`, `updated_by`, `deleted_by` + relations `creator`, `editor`, `destroyer`.
  - `CascadesSoftDeletes` : suppression et restauration en cascade des relations enfants.
  - `HasSingleDefault` : un seul élément « par défaut » par groupe, promotion automatique.
  - `HasImmutableAttributes` : attributs non modifiables après création.
  - `HasOptimisticLocking` : verrouillage optimiste par numéro de version (`StaleModelException`).
  - `Searchable` : recherche multi-mots et multi-colonnes, relations comprises, jokers échappés.
- Fichier de configuration publiable `config/eloquent-traits.php` (`php artisan vendor:publish --tag=eloquent-traits-config`).
- `GeneratesSlug` : sources multiples, séparateur, longueur maximale, unicité par portée, `findBySlug()`, portée `whereSlug()`.
- `UseUuid` : UUID v4, v7 ou ordonnés, génération à l'instanciation désactivable.
- `CompressImage` : largeur maximale, compression automatique au `saved`.
- `GeneratesThumbnail` : modes `cover` / `contain` / `scale`, qualité, suppression de l'ancienne miniature, nettoyage quand la source est retirée.
- `DeletesFilesOnModel` : suppression sur tous les disques en option, méthode publique `deleteFiles()`.
- Compatibilité Laravel 13, CI GitHub Actions (PHP 8.2 → 8.4, Laravel 11 → 13), Laravel Pint.

### Corrigé

- `GeneratesSlug` : erreur fatale PHP quand le modèle redéfinissait `$slugSourceField` ou `$slugColumn`
  (propriétés déclarées dans le trait) ; slugs en doublon avec les éléments en corbeille ou masqués par une portée globale ;
  slug vide pour les chaînes non translittérables ; une requête par suffixe testé.
- `CompressImage` : la compression n'était jamais déclenchée automatiquement ; un fichier `.webp` existant pouvait être écrasé ;
  un fichier pouvait être remplacé par une version plus lourde.
- `GeneratesThumbnail` : génération automatique désactivée (hook commenté) ; détection de changement erronée à la création ;
  un modèle non enregistré était inséré en base ; anciennes miniatures jamais supprimées ; requête HTTP sans délai maximal ;
  driver GD imposé.
- `DeletesFilesOnModel` : fichiers supprimés avant l'écriture en base (perdus en cas d'échec ou de rollback) ;
  suppression d'un fichier encore référencé par un autre champ ; tentative de suppression des URL distantes.

### Modifié (rupture)

- `intervention/image-laravel` n'est plus requis (suggéré) ; le driver d'images se règle dans la configuration.
- `CompressImage` et `GeneratesThumbnail` agissent automatiquement après chaque sauvegarde (désactivable).
- `compressImageLogic()`, `generateThumbnail()` et les accesseurs de configuration sont publics.
- `DeletesFilesOnModel` : méthodes statiques internes `deleteModelFiles()` / `deleteFile()` remplacées par `deleteFiles()` / `deleteStoredFile()`.
- Configuration par défaut lue depuis `config/eloquent-traits.php`.
- Retrait du champ `version` de `composer.json` (déduit des tags Git).

## [0.1.0] - 2026-01-05

### Ajouté

- Traits `CompressImage`, `GeneratesThumbnail`, `DeletesFilesOnModel`, `GeneratesSlug`, `UseUuid`.

[1.0.0]: https://github.com/Samy-Green/laravel-eloquent-traits/compare/v0.1.0...v1.0.0
[0.1.0]: https://github.com/Samy-Green/laravel-eloquent-traits/releases/tag/v0.1.0
