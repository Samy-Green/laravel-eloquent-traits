<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Support\Images;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Génère des miniatures WebP à partir d'images locales ou distantes,
 * automatiquement après chaque enregistrement où l'image source change.
 *
 * Propriété optionnelle du modèle :
 * - array $thumbnailConfig  Liste de configurations :
 *     [
 *         'source'  => 'photo_path',     // champ de l'image source
 *         'target'  => 'thumbnail',      // champ recevant le chemin de la miniature
 *         'width'   => 300,
 *         'height'  => 200,
 *         'fit'     => 'cover',          // 'cover' | 'contain' | 'scale'
 *         'disk'    => 'public',
 *         'prefix'  => 'thumbnails/',
 *         'quality' => 80,
 *     ]
 * - bool  $generateThumbnailsAutomatically  Génération automatique au 'saved' (défaut : true).
 */
trait GeneratesThumbnail
{
    /**
     * Sources modifiées lors de la sauvegarde en cours (capturées au 'saving').
     *
     * @var array<int, string>
     */
    protected array $pendingThumbnailSources = [];

    public static function bootGeneratesThumbnail(): void
    {
        // On capture les sources modifiées AVANT l'écriture : d'autres hooks
        // 'saved' (ex. CompressImage) peuvent resynchroniser le modèle ensuite.
        static::saving(function (Model $model): void {
            $model->pendingThumbnailSources = collect($model->getThumbnailConfig())
                ->map(fn (array $config) => $config['source'] ?? 'image')
                ->filter(fn (string $source) => $model->isDirty($source))
                ->values()
                ->all();
        });

        static::saved(function (Model $model): void {
            $sources = $model->pendingThumbnailSources;
            $model->pendingThumbnailSources = [];

            if ($sources !== [] && $model->shouldGenerateThumbnailsAutomatically()) {
                $model->generateThumbnailsFor($sources);
            }
        });
    }

    /**
     * Génère les miniatures dont la source a changé lors de la dernière sauvegarde.
     *
     * @param  bool  $force  Régénère toutes les miniatures, même si la source n'a pas changé.
     */
    public function generateThumbnail(bool $force = false): void
    {
        $sources = collect($this->getThumbnailConfig())
            ->map(fn (array $config) => $config['source'] ?? 'image')
            ->filter(fn (string $source) => $force || $this->isDirty($source) || $this->wasChanged($source))
            ->all();

        $this->generateThumbnailsFor($sources);
    }

    /**
     * Génère les miniatures des configurations dont la source figure dans la liste.
     *
     * @param  array<int, string>  $sources
     */
    protected function generateThumbnailsFor(array $sources): void
    {
        foreach ($this->getThumbnailConfig() as $config) {
            $config = $this->normalizeThumbnailConfig($config);

            if (! in_array($config['source'], $sources, true)) {
                continue;
            }

            if (blank($this->getAttribute($config['source']))) {
                $this->clearThumbnail($config);

                continue;
            }

            $this->generateThumbnailLogic($config);
        }
    }

    /**
     * Configuration par défaut (surchargée par la propriété $thumbnailConfig
     * ou par la redéfinition de cette méthode).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getThumbnailConfig(): array
    {
        return property_exists($this, 'thumbnailConfig')
            ? (array) $this->thumbnailConfig
            : [['source' => 'image', 'target' => 'thumbnail']];
    }

    /**
     * Génère une miniature pour une configuration donnée.
     *
     * @param  array<string, mixed>  $config
     */
    public function generateThumbnailLogic(array $config = []): ?string
    {
        $config = $this->normalizeThumbnailConfig($config);
        $sourcePath = $this->getAttribute($config['source']);

        if (! is_string($sourcePath) || $sourcePath === '') {
            return null;
        }

        try {
            $content = $this->resolveImageContent($sourcePath, $config['disk']);

            if (! $content) {
                return null;
            }

            $image = Images::manager()->read($content);

            match ($config['fit']) {
                'contain' => $image->contain($config['width'], $config['height']),
                'scale' => $image->scaleDown($config['width'], $config['height']),
                default => $image->cover($config['width'], $config['height']),
            };

            $newPath = $this->generateThumbnailPath($sourcePath, $config['prefix']);
            $previous = $this->getAttribute($config['target']);

            Storage::disk($config['disk'])->put($newPath, (string) $image->toWebp($config['quality']));

            if ($previous && $previous !== $newPath && $config['delete_previous']) {
                Storage::disk($config['disk'])->delete($previous);
            }

            $this->persistThumbnailAttribute($config['target'], $newPath);

            return $newPath;
        } catch (Throwable $e) {
            Log::warning('Génération de miniature échouée.', [
                'model' => static::class,
                'key' => $this->getKey(),
                'source' => $sourcePath,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Vide la miniature (et supprime son fichier) quand la source est retirée.
     *
     * @param  array<string, mixed>  $config
     */
    protected function clearThumbnail(array $config): void
    {
        $previous = $this->getAttribute($config['target']);

        if (! $previous) {
            return;
        }

        if ($config['delete_previous'] && ! Images::isRemote($previous)) {
            Storage::disk($config['disk'])->delete($previous);
        }

        $this->persistThumbnailAttribute($config['target'], null);
    }

    /**
     * Met à jour le champ cible ; ne sauvegarde que si le modèle existe déjà.
     */
    protected function persistThumbnailAttribute(string $target, ?string $value): void
    {
        $this->setAttribute($target, $value);

        if ($this->exists) {
            $this->saveQuietly();
        }
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function normalizeThumbnailConfig(array $config): array
    {
        return [
            'source' => $config['source'] ?? 'image',
            'target' => $config['target'] ?? 'thumbnail',
            'width' => (int) ($config['width'] ?? 200),
            'height' => (int) ($config['height'] ?? 150),
            'fit' => $config['fit'] ?? 'cover',
            'disk' => $config['disk'] ?? (property_exists($this, 'defaultImageDisk')
                ? $this->defaultImageDisk
                : config('eloquent-traits.images.disk', 'public')),
            'prefix' => $config['prefix'] ?? 'thumbnails/',
            'quality' => (int) ($config['quality'] ?? config('eloquent-traits.images.thumbnails.quality', 80)),
            'delete_previous' => (bool) ($config['delete_previous'] ?? config('eloquent-traits.images.thumbnails.delete_previous', true)),
        ];
    }

    /**
     * Lit le contenu de l'image source (disque ou URL distante).
     */
    protected function resolveImageContent(string $path, string $disk): ?string
    {
        if (Images::isRemote($path)) {
            $response = Http::timeout((int) config('eloquent-traits.images.thumbnails.http_timeout', 10))->get($path);

            return $response->successful() ? $response->body() : null;
        }

        $storage = Storage::disk($disk);

        return $storage->exists($path) ? $storage->get($path) : null;
    }

    /**
     * Construit le chemin de la miniature : {prefix}{nom}_{identifiant}_thumb.webp
     */
    protected function generateThumbnailPath(string $sourcePath, string $prefix): string
    {
        $filename = Str::slug(pathinfo(parse_url($sourcePath, PHP_URL_PATH) ?: $sourcePath, PATHINFO_FILENAME)) ?: 'image';
        $identifier = $this->getKey() ?? Str::lower(Str::random(8));

        return ($prefix === '' ? '' : Str::finish($prefix, '/')).$filename.'_'.$identifier.'_thumb.webp';
    }

    public function shouldGenerateThumbnailsAutomatically(): bool
    {
        return property_exists($this, 'generateThumbnailsAutomatically')
            ? (bool) $this->generateThumbnailsAutomatically
            : true;
    }
}
