# Guide de migration

## De 0.1 vers 1.0

### Dépendances

`intervention/image-laravel` n'est plus installé automatiquement. Le paquet utilise directement
`intervention/image` avec le driver défini dans `config/eloquent-traits.php` (`gd` par défaut).
Si vous utilisez la façade `Image` dans votre application, ajoutez-la vous-même :

```bash
composer require intervention/image-laravel
```

Le gestionnaire d'images de l'application est alors réutilisé automatiquement.

### CompressImage et GeneratesThumbnail : traitement automatique

En 0.1, `CompressImage` n'avait aucun hook et celui de `GeneratesThumbnail` était commenté :
il fallait appeler `compressImageLogic()` / `generateThumbnail()` à la main.
En 1.0, ils s'exécutent après chaque sauvegarde où le champ source change.
Pour conserver l'ancien comportement :

```php
protected bool $compressImagesAutomatically = false;
protected bool $generateThumbnailsAutomatically = false;
```

Si vous appeliez ces méthodes juste après `save()`, retirez ces appels pour éviter un double traitement.

### GeneratesThumbnail

- Le nom de fichier repose désormais sur la clé primaire (`{prefix}{nom}_{id}_thumb.webp`) et non plus sur `slug`.
- La source par défaut est `image` (au lieu d'un mélange `image` / `photo_path`) : précisez `source` dans votre configuration.
- L'ancienne miniature est supprimée quand elle est régénérée (`'delete_previous' => false` pour l'éviter).

### DeletesFilesOnModel

- Les méthodes statiques protégées `deleteModelFiles($model)` et `deleteFile($path, $disks)` sont remplacées
  par les méthodes d'instance `deleteFiles(?array $fields)` et `deleteStoredFile(string $path)`.
- Les suppressions ont lieu après l'écriture en base (et après validation de la transaction).
- `getFileFields()` et `getFileDisks()` sont publics : si vous les redéfinissez, passez-les en `public`.

### GeneratesSlug / CompressImage / UseUuid

Les accesseurs (`getSlugColumn()`, `getCompressibleImageFields()`, ...) et les hooks (`initializeUseUuid()`)
sont publics. Si vous les redéfinissiez en `protected`, passez-les en `public`.

Vous pouvez maintenant redéfinir `$slugSourceField` / `$slugColumn` directement dans le modèle
(cela provoquait une erreur fatale en 0.1).
