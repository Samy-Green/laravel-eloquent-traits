<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Support\Images;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Compresse (et convertit en WebP) les images trop lourdes référencées par
 * le modèle, automatiquement après chaque enregistrement où le champ change.
 *
 * Propriétés optionnelles du modèle :
 * - array $compressibleImageFields  Champs ['champ' => 'disque'] ou ['champ'] (disque par défaut).
 * - int   $imageCompressionMaxSize  Taille max en Ko (défaut : config 'images.compression.max_size').
 * - int|null $imageCompressionMaxWidth  Largeur max en pixels (défaut : config).
 * - string $defaultImageDisk        Disque par défaut (défaut : config 'images.disk').
 * - bool  $compressImagesAutomatically  Compression automatique au 'saved' (défaut : true).
 */
trait CompressImage
{
    /**
     * Champs modifiés lors de la sauvegarde en cours (capturés au 'saving').
     *
     * @var array<string, string>
     */
    protected array $pendingImageCompressions = [];

    public static function bootCompressImage(): void
    {
        static::saving(function (Model $model): void {
            $model->pendingImageCompressions = array_filter(
                $model->resolveCompressibleImageFields(),
                fn (string $disk, string $field) => $model->isDirty($field),
                ARRAY_FILTER_USE_BOTH,
            );
        });

        static::saved(function (Model $model): void {
            $fields = $model->pendingImageCompressions;
            $model->pendingImageCompressions = [];

            if ($fields !== [] && $model->shouldCompressImagesAutomatically()) {
                $model->compressImageFields($fields);
            }
        });
    }

    /**
     * Compresse les images des champs modifiés lors de la dernière sauvegarde.
     *
     * @param  bool  $force  Compresse tous les champs, même s'ils n'ont pas changé.
     */
    public function compressImageLogic(bool $force = false): void
    {
        $this->compressImageFields(array_filter(
            $this->resolveCompressibleImageFields(),
            fn (string $disk, string $field) => $force || $this->isDirty($field) || $this->wasChanged($field),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /**
     * @param  array<string, string>  $fields  ['champ' => 'disque']
     */
    protected function compressImageFields(array $fields): void
    {
        foreach ($fields as $field => $disk) {
            $path = $this->getAttribute($field);

            if (! is_string($path) || $path === '' || Images::isRemote($path)) {
                continue;
            }

            $this->compressStoredImage($field, $path, $disk);
        }
    }

    /**
     * Normalise la configuration en ['champ' => 'disque'].
     *
     * @return array<string, string>
     */
    public function resolveCompressibleImageFields(): array
    {
        $fields = [];

        foreach ($this->getCompressibleImageFields() as $field => $disk) {
            if (is_int($field)) {
                $fields[$disk] = $this->getDefaultImageDisk();
            } else {
                $fields[$field] = $disk;
            }
        }

        return $fields;
    }

    /**
     * Compresse une image stockée et met à jour le champ si son chemin change.
     */
    protected function compressStoredImage(string $field, string $path, string $disk): void
    {
        try {
            $storage = Storage::disk($disk);

            if (! $storage->exists($path)) {
                return;
            }

            $content = $storage->get($path);
            $maxKb = $this->getImageCompressionMaxSize();

            if (! $content || strlen($content) / 1024 <= $maxKb) {
                return;
            }

            $image = Images::manager()->read($content);

            if (($maxWidth = $this->getImageCompressionMaxWidth()) !== null) {
                $image->scaleDown(width: $maxWidth);
            }

            $quality = (int) config('eloquent-traits.images.compression.quality', 85);
            $minQuality = (int) config('eloquent-traits.images.compression.min_quality', 50);
            $step = max(1, (int) config('eloquent-traits.images.compression.quality_step', 10));

            do {
                $encoded = (string) $image->toWebp($quality);
                $quality -= $step;
            } while (strlen($encoded) / 1024 > $maxKb && $quality >= $minQuality);

            // Inutile de remplacer le fichier si la compression ne fait rien gagner.
            if (strlen($encoded) >= strlen($content)) {
                return;
            }

            $newPath = preg_replace('/\.[^.\/]+$/', '', $path).'.webp';

            if ($newPath === $path) {
                $storage->put($path, $encoded);

                return;
            }

            // Ne jamais écraser un autre fichier existant.
            if ($storage->exists($newPath)) {
                $newPath = preg_replace('/\.webp$/', '', $newPath).'-'.substr(md5($path), 0, 8).'.webp';
            }

            $storage->put($newPath, $encoded);
            $storage->delete($path);

            $this->setAttribute($field, $newPath);

            if ($this->exists) {
                $this->saveQuietly();
            }
        } catch (Throwable $e) {
            Log::warning('Compression d\'image échouée.', [
                'model' => static::class,
                'key' => $this->getKey(),
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array<int|string, string>
     */
    public function getCompressibleImageFields(): array
    {
        return property_exists($this, 'compressibleImageFields') ? (array) $this->compressibleImageFields : [];
    }

    public function getImageCompressionMaxSize(): int
    {
        return property_exists($this, 'imageCompressionMaxSize')
            ? (int) $this->imageCompressionMaxSize
            : (int) config('eloquent-traits.images.compression.max_size', 500);
    }

    public function getImageCompressionMaxWidth(): ?int
    {
        $width = property_exists($this, 'imageCompressionMaxWidth')
            ? $this->imageCompressionMaxWidth
            : config('eloquent-traits.images.compression.max_width');

        return $width === null ? null : (int) $width;
    }

    public function getDefaultImageDisk(): string
    {
        return property_exists($this, 'defaultImageDisk')
            ? (string) $this->defaultImageDisk
            : (string) config('eloquent-traits.images.disk', 'public');
    }

    public function shouldCompressImagesAutomatically(): bool
    {
        return property_exists($this, 'compressImagesAutomatically') ? (bool) $this->compressImagesAutomatically : true;
    }
}
