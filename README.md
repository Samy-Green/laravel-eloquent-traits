# Laravel Eloquent Traits

[![Tests](https://github.com/Samy-Green/laravel-eloquent-traits/actions/workflows/tests.yml/badge.svg)](https://github.com/Samy-Green/laravel-eloquent-traits/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/bouleluciole/laravel-eloquent-traits.svg)](https://packagist.org/packages/bouleluciole/laravel-eloquent-traits)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Une collection de **18 traits Eloquent** robustes, testés et configurables pour automatiser les tâches
répétitives de vos modèles Laravel : médias (compression, miniatures, nettoyage), identifiants (slugs, UUID,
jetons, références), cycle de vie (publication, expiration, activation), ordre manuel, auteurs, cascades,
intégrité (attributs immuables, verrouillage optimiste) et recherche.

- PHP 8.2+ · Laravel 11, 12 et 13
- Aucune migration imposée : chaque trait s'appuie sur des colonnes que vous choisissez.
- Configuration par **propriétés optionnelles** du modèle — jamais déclarées dans les traits, donc librement redéfinissables.

## Sommaire

| Domaine | Traits |
| --- | --- |
| Médias | [`CompressImage`](#compressimage) · [`GeneratesThumbnail`](#generatesthumbnail) · [`DeletesFilesOnModel`](#deletesfilesonmodel) |
| Identifiants | [`GeneratesSlug`](#generatesslug) · [`UseUuid`](#useuuid) · [`GeneratesUniqueToken`](#generatesuniquetoken) · [`HasSequentialReference`](#hassequentialreference) |
| Cycle de vie | [`HasPublication`](#haspublication) · [`HasExpiration`](#hasexpiration) · [`HasActiveState`](#hasactivestate) |
| Organisation | [`HasPosition`](#hasposition) · [`HasSingleDefault`](#hassingledefault) · [`CascadesSoftDeletes`](#cascadessoftdeletes) |
| Traçabilité & intégrité | [`TracksUserstamps`](#tracksuserstamps) · [`HasImmutableAttributes`](#hasimmutableattributes) · [`HasOptimisticLocking`](#hasoptimisticlocking) |
| Données | [`SanitizesAttributes`](#sanitizesattributes) · [`Searchable`](#searchable) |

## Installation

```bash
composer require bouleluciole/laravel-eloquent-traits
```

Publier la configuration (facultatif) :

```bash
php artisan vendor:publish --tag=eloquent-traits-config
```

Les traits d'images utilisent [intervention/image](https://image.intervention.io) v3 avec l'extension `gd`
(ou `imagick`, voir `images.driver`). Si `intervention/image-laravel` est installé, le gestionnaire d'images
de votre application est réutilisé.

---

## Médias

### CompressImage

Compresse en WebP les images dépassant une taille donnée (et les redimensionne au besoin) après chaque
sauvegarde où le champ change. L'ancien fichier est supprimé et le champ mis à jour.

```php
use EloquentTraits\Traits\CompressImage;

class Post extends Model
{
    use CompressImage;

    protected array $compressibleImageFields = ['cover', 'avatar' => 's3']; // champ => disque
    protected int $imageCompressionMaxSize = 800;   // Ko (défaut : 500)
    protected int $imageCompressionMaxWidth = 1920; // px (défaut : aucun)
    // protected bool $compressImagesAutomatically = false;
}

$post->compressImageLogic(force: true); // traitement manuel
```

### GeneratesThumbnail

Génère des miniatures WebP (fichiers locaux ou URL distantes) quand l'image source change, supprime
l'ancienne miniature et vide le champ quand la source est retirée.

```php
use EloquentTraits\Traits\GeneratesThumbnail;

class Photo extends Model
{
    use GeneratesThumbnail;

    protected array $thumbnailConfig = [
        ['source' => 'path', 'target' => 'thumbnail', 'width' => 300, 'height' => 200, 'prefix' => 'thumbs/'],
        ['source' => 'avatar', 'target' => 'avatar_thumb', 'width' => 64, 'height' => 64, 'fit' => 'contain', 'disk' => 's3'],
    ];
}
```

Options par configuration : `source`, `target`, `width`, `height`, `fit` (`cover` · `contain` · `scale`),
`disk`, `prefix`, `quality`, `delete_previous`.

### DeletesFilesOnModel

Supprime les fichiers d'un modèle lors de sa suppression définitive (pas au soft delete) et l'ancien
fichier d'un champ remplacé. Les suppressions ont lieu **après validation de la transaction** : un rollback
ne fait jamais perdre de fichier.

```php
use EloquentTraits\Traits\DeletesFilesOnModel;

class Document extends Model
{
    use DeletesFilesOnModel;

    protected array $fileFields = ['file_path', 'attachment'];
    protected array $fileDisks = ['public', 's3'];   // défaut : config files.disks
    // protected bool $deleteFilesOnAllDisks = true; // défaut : premier disque trouvé
}
```

---

## Identifiants

### GeneratesSlug

Slug unique (corbeille comprise), régénéré quand la source change sauf si le slug a été modifié à la main.

```php
use EloquentTraits\Traits\GeneratesSlug;

class Article extends Model
{
    use GeneratesSlug;

    protected string|array $slugSourceField = ['title', 'subtitle']; // défaut : 'name'
    protected string $slugColumn = 'slug';
    protected int $slugMaxLength = 80;
    protected array $slugUniqueScopes = ['blog_id'];   // unicité par blog
    // protected bool $slugRegenerateOnUpdate = false; // slug figé après création
}

Article::findBySlug('mon-article');
Article::whereSlug('mon-article')->firstOrFail();
```

### UseUuid

Clé primaire UUID générée à l'instanciation et à la création.

```php
use EloquentTraits\Traits\UseUuid;

class Order extends Model
{
    use UseUuid;

    protected string $uuidVersion = 'v7';               // 'v4' (défaut), 'v7', 'ordered'
    // protected bool $generateUuidOnInstantiation = false;
}
```

### GeneratesUniqueToken

Jetons aléatoires uniques (liens de partage, invitations, codes à saisir).

```php
use EloquentTraits\Traits\GeneratesUniqueToken;

class Invitation extends Model
{
    use GeneratesUniqueToken;

    protected array $uniqueTokens = [
        'token' => 40,
        'code'  => ['length' => 6, 'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 'prefix' => 'INV-'],
    ];
}

$invitation->regenerateToken('token');
Invitation::findByToken($token);
```

### HasSequentialReference

Références lisibles et séquentielles, remises à zéro à chaque période et par portée.

```php
use EloquentTraits\Traits\HasSequentialReference;

class Invoice extends Model
{
    use HasSequentialReference;

    protected string $referenceFormat = 'FAC-{Y}-{seq}'; // FAC-2026-00001 (jetons : {Y} {y} {m} {d} {seq})
    protected int $referencePadding = 5;
    protected array $referenceScopes = ['company_id'];   // une séquence par société
}
```

> Ajoutez un index unique sur la colonne et créez vos enregistrements dans une transaction
> pour une sécurité totale en cas de forte concurrence.

---

## Cycle de vie

### HasPublication

```php
use EloquentTraits\Traits\HasPublication; // colonne : published_at

Post::published()->get();   // date passée
Post::scheduled()->get();   // date future
Post::draft()->get();       // null
Post::unpublished()->get(); // brouillons + programmés

$post->publish();                     // maintenant
$post->publish(now()->addWeek());     // programmé
$post->unpublish();
$post->isPublished(); $post->isScheduled(); $post->isDraft();
```

### HasExpiration

```php
use EloquentTraits\Traits\HasExpiration; // colonne : expires_at (null = n'expire jamais)

Invitation::expired()->get();
Invitation::notExpired()->get();
Invitation::expiringWithin('3 days')->get();
Invitation::deleteExpired(); // à planifier dans le scheduler

$invitation->expireAt('7 days');       // ou une date, un DateInterval, des secondes
$invitation->extendExpiration('1 day');
$invitation->expire();
$invitation->isExpired();
$invitation->timeUntilExpiration();   // CarbonInterval
```

### HasActiveState

```php
use EloquentTraits\Traits\HasActiveState; // colonne : is_active

Coupon::active()->get();
Coupon::inactive()->get();
$coupon->activate(); $coupon->deactivate(); $coupon->toggleActive();

// Masquer les inactifs partout, comme SoftDeletes :
protected bool $hideInactiveByDefault = true;
Coupon::withInactive()->get();
Coupon::onlyInactive()->get();
```

---

## Organisation

### HasPosition

Ordre manuel (glisser-déposer) par groupe ; les autres éléments sont décalés par requêtes groupées.

```php
use EloquentTraits\Traits\HasPosition;

class Section extends Model
{
    use HasPosition;

    protected array $positionGroups = ['page_id']; // colonne : position (à partir de 1)
}

Section::ordered()->get();
$section->moveTo(3); $section->moveUp(); $section->moveDown();
$section->moveToStart(); $section->moveToEnd();
$section->swapPositionWith($other);
Section::setNewOrder([$id3, $id1, $id2]); // après un glisser-déposer
```

Ajout en fin de groupe à la création, déplacement en fin du nouveau groupe quand le groupe change,
trou refermé à la suppression définitive.

### HasSingleDefault

Un seul élément « par défaut » par groupe (adresse principale, carte favorite...).

```php
use EloquentTraits\Traits\HasSingleDefault;

class Address extends Model
{
    use HasSingleDefault;

    protected array $defaultFlagGroups = ['user_id']; // colonne : is_default
    // protected bool $alwaysHaveDefault = false;
}

$address->makeDefault();           // les autres adresses de l'utilisateur ne le sont plus
Address::defaultFor(['user_id' => $user->id]);
Address::onlyDefault()->get();
```

Avec `$alwaysHaveDefault` (par défaut), le premier élément d'un groupe devient le défaut et un autre
est promu quand le défaut est supprimé.

### CascadesSoftDeletes

```php
use EloquentTraits\Traits\CascadesSoftDeletes;

class Post extends Model
{
    use CascadesSoftDeletes, SoftDeletes;

    protected array $cascadeDeletes = ['comments', 'attachments']; // HasOne / HasMany / MorphOne / MorphMany
}
```

- Soft delete : les enfants utilisant `SoftDeletes` sont supprimés via Eloquent (cascades imbriquées comprises) ;
  les autres sont conservés.
- `forceDelete()` : les enfants sont supprimés définitivement avant le parent.
- `restore()` : seuls les enfants supprimés en même temps que le parent sont restaurés.

---

## Traçabilité & intégrité

### TracksUserstamps

```php
use EloquentTraits\Traits\TracksUserstamps; // created_by, updated_by, deleted_by (avec SoftDeletes)

$post->creator; $post->editor; $post->destroyer;

Post::withoutUserstamps(fn () => $post->update([...])); // import, tâche système

// protected ?string $updatedByColumn = null; // désactiver une colonne
```

Garde d'authentification et modèle utilisateur : `config/eloquent-traits.php` (`userstamps`).

### HasImmutableAttributes

```php
use EloquentTraits\Traits\HasImmutableAttributes;

class Invoice extends Model
{
    use HasImmutableAttributes;

    protected array $immutable = ['reference', 'amount'];
    // protected bool $immutableAllowsFilling = false; // interdit aussi de renseigner un attribut resté null
}

$invoice->update(['amount' => 10]); // ImmutableAttributeException
Invoice::withoutImmutability(fn () => $invoice->update(['amount' => 10]));
```

### HasOptimisticLocking

Empêche d'écraser silencieusement les modifications d'un autre utilisateur.

```php
use EloquentTraits\Traits\HasOptimisticLocking; // colonne entière : lock_version

try {
    $order->update($request->validated());
} catch (\EloquentTraits\Exceptions\StaleModelException $e) {
    return back()->withErrors('Cette commande a été modifiée entre-temps, rechargez la page.');
}
```

Chaque mise à jour réserve atomiquement la version suivante (`UPDATE ... WHERE lock_version = ?`).
Pour un formulaire, transmettez la version lue (`$order->getLockVersion()`) dans un champ caché et
incluez `lock_version` dans les données de la mise à jour : c'est cette version qui est contrôlée.

---

## Données

### SanitizesAttributes

```php
use EloquentTraits\Traits\SanitizesAttributes;

class Customer extends Model
{
    use SanitizesAttributes;

    protected array $sanitize = [
        'email' => 'lower',
        'name'  => ['squish', 'title'],
        'phone' => 'digits',
        'code'  => 'trim|upper',
    ];
    // protected bool $sanitizeAllStrings = false; // pas de trim/null global
    // protected array $sanitizeExcept = ['password'];

    // Filtre personnalisé utilisable sous le nom « iban » :
    protected function sanitizeIban(string $value): string
    {
        return strtoupper(str_replace(' ', '', $value));
    }
}
```

Filtres : `trim`, `squish`, `lower`, `upper`, `title`, `ucfirst`, `strip_tags`, `empty_to_null`,
`digits`, `alpha_num`, `slug`, `nl2space`.

### Searchable

```php
use EloquentTraits\Traits\Searchable;

class Post extends Model
{
    use Searchable;

    protected array $searchable = ['title', 'body', 'author.name', 'tags.label'];
}

Post::search($request->q)->paginate();          // chaque mot doit correspondre
Post::search('"phrase exacte" laravel')->get();
Post::search('laravel', ['title'])->get();      // colonnes ponctuelles
```

Insensible à la casse (ILIKE sous PostgreSQL), jokers `%` et `_` saisis traités littéralement.

---

## Tests

```bash
composer test   # Pest
composer lint   # Laravel Pint
```

## Migration depuis 0.1

Voir [UPGRADE.md](UPGRADE.md). Historique complet : [CHANGELOG.md](CHANGELOG.md).

## Contribution

Les contributions sont les bienvenues, voir [CONTRIBUTING.md](CONTRIBUTING.md).

## Licence

MIT — voir [LICENSE](LICENSE). Développé par **Boule Luciole**.
