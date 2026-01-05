<?php

namespace Vendor\EloquentTraits\Traits;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait CompressImage
{
  /**
   * @param bool $force Utile pour forcer la compression même si Eloquent ne détecte pas de changement (ex: tests)
   */
  public function compressImageLogic(bool $force = false)
  {
    foreach ($this->getCompressibleImageFields() as $field => $disk) {
      if (is_int($field)) {
        $field = $disk;
        $disk = $this->getDefaultImageDisk();
      }

      // Si ce n'est pas forcé ET que le champ n'a pas changé, on saute
      if (!$force && !$this->wasChanged($field)) {
        continue;
      }

      $path = $this->{$field};

      if (!$path || Str::startsWith($path, ['http://', 'https://'])) {
        continue;
      }

      static::compressLocalImageIfNeeded(
        $this,
        $field,
        $path,
        $this->getImageCompressionMaxSize(),
        $disk
      );
    }
  }

  protected function getCompressibleImageFields(): array
  {
    return $this->compressibleImageFields ?? [];
  }
  protected function getImageCompressionMaxSize(): int
  {
    return $this->imageCompressionMaxSize ?? 500;
  }
  protected function getDefaultImageDisk(): string
  {
    return $this->defaultImageDisk ?? 'public';
  }

  protected static function compressLocalImageIfNeeded($model, string $field, string $path, int $maxKb, string $disk)
  {
    try {
      $storage = Storage::disk($disk);
      if (!$storage->exists($path)) return;

      $content = $storage->get($path);
      if (!$content) {
          Log::error("Fichier introuvable sur le disque fake : " . $path);
          return;
      }
      
      $sizeKb = strlen($content) / 1024;



      if ($sizeKb <= $maxKb) return;

      $image = Image::read($content);
      $quality = 85;
      
      // return $quality;

      do {
        $encoded = $image->toWebp($quality);
        $currentSizeKb = strlen($encoded) / 1024;
        $quality -= 10;
      } while ($currentSizeKb > $maxKb && $quality >= 50);

      // --- GESTION DU NETTOYAGE ---
      // Si tu veux changer l'extension en .webp pour gagner encore plus de place :
      $newPath = preg_replace('/\.[^.]+$/', '.webp', $path);

      if ($newPath !== $path) {
        // On enregistre le nouveau fichier
        $storage->put($newPath, (string)$encoded);
        // On SUPPRIME l'ancien (ex: le .png ou .jpg lourd)
        $storage->delete($path);
        // On met à jour le modèle pour pointer sur le nouveau .webp
        $model->{$field} = $newPath;
        // Si le modèle existe déjà en DB, on sauve le nouveau nom de fichier sans déclencher d'événements
        if ($model->exists) {
          $model->saveQuietly();
        }
      } else {
        // Si l'extension est déjà .webp, on se contente d'écraser
        $storage->put($path, (string)$encoded);
      }
    } catch (\Throwable $e) {
      Log::error('Compression image échouée', ['path' => $path, 'error' => $e->getMessage()]);
    }
  }
}
