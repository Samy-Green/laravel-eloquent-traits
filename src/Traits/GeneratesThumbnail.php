<?php

namespace EloquentTraits\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Laravel\Facades\Image;

trait GeneratesThumbnail
{
  /**
   * Boot du trait : génère le thumbnail automatiquement au 'saved'.
   */
  // protected static function bootGeneratesThumbnail()
  // {
  //   static::saved(function ($model) {
  //     $model->generateThumbnail();
  //   });
  // }

  /**
   * @param bool $force Utile pour forcer la compression même si Eloquent ne détecte pas de changement (ex: tests)
   */
  public function generateThumbnail($force = false)
  {
    foreach ($this->getThumbnailConfig() as $config) {
      $sourceField = $config['source'] ?? 'photo_path';

      if (($this->wasChanged($sourceField) || $force) && $this->{$sourceField}) {
        $this->generateThumbnailLogic($config);
      }
    }
  }

  /**
   * Configuration par défaut (peut être surchargée dans le modèle)
   */
  public function getThumbnailConfig(): array
  {
    return $this->thumbnailConfig ?? [
      [
        'source' => 'image',
        'target' => 'thumbnail',
        'width'  => 200,
        'height' => 150,
        'disk'   => $this->defaultImageDisk ?? 'public',
        'prefix' => 'thumbnails/'
      ]
    ];
  }

  public function generateThumbnailLogic(array $config = [])
  {
    $sourceField = $config['source'] ?? 'photo_path';
    $targetField = $config['target'] ?? 'thumbnail';
    $width = $config['width'] ?? 200;
    $height = $config['height'] ?? 150;
    $disk = $config['disk'] ?? ($this->defaultImageDisk ?? 'public');
    $prefix = $config['prefix'] ?? 'thumbnails/';

    $sourcePath = $this->{$sourceField};
    if (!$sourcePath) return;

    try {
      $content = $this->resolveImageContent($sourcePath, $disk);
      if (!$content) return;

      // Résolution du driver (Facade si dispo, sinon Manager direct pour les tests)
      $image = class_exists(Image::class)
        ? Image::read($content)
        : (new ImageManager(Driver::class))->read($content);

      $image->cover($width, $height);
      $encoded = $image->toWebp(80);

      $newPath = $this->generateThumbnailPath($sourcePath, $prefix);

      Storage::disk($disk)->put($newPath, (string)$encoded);

      $this->forceFill([$targetField => $newPath])->saveQuietly();
    } catch (\Throwable $e) {
      Log::error("Erreur génération thumbnail [{$this->id}] : " . $e->getMessage());
    }
  }

  protected function resolveImageContent($path, $disk)
  {
    if (Str::startsWith($path, ['http://', 'https://'])) {
      $response = Http::get($path);
      return $response->successful() ? $response->body() : null;
    }

    if (Storage::disk($disk)->exists($path)) {
      return Storage::disk($disk)->get($path);
    }

    return null;
  }

  protected function generateThumbnailPath($sourcePath, $prefix): string
  {
    $filename = pathinfo($sourcePath, PATHINFO_FILENAME);
    // Ajout d'un hash partiel ou slug pour éviter les collisions
    $identifier = $this->slug ?? (method_exists($this, 'getKey') ? $this->getKey() : Str::random(5));

    return $prefix . $filename . '_' . $identifier . '_thumb.webp';
  }
}
