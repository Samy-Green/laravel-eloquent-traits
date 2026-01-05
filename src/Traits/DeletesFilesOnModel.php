<?php

namespace Vendor\EloquentTraits\Traits;

use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\SoftDeletes;

trait DeletesFilesOnModel
{
  protected static function bootDeletesFilesOnModel()
  {
    // Suppression définitive (sans soft delete)
    static::deleting(function ($model) {
      if (! static::usesSoftDeletes($model)) {
        static::deleteModelFiles($model);
      }
    });

    // Suppression définitive AVEC soft delete
    if (method_exists(static::class, 'forceDeleting')) {
      static::forceDeleting(function ($model) {
        static::deleteModelFiles($model);
      });
    }

    // Mise à jour : suppression des anciens fichiers si le champ change
    static::updating(function ($model) {
      foreach ($model->getFileFields() as $field) {
        if ($model->isDirty($field)) {
          $oldPath = $model->getOriginal($field);
          if ($oldPath) {
            static::deleteFile($oldPath, $model->getFileDisks());
          }
        }
      }
    });
  }

  /**
   * Vérifie si le modèle utilise SoftDeletes
   */
  protected static function usesSoftDeletes($model): bool
  {
    return in_array(
      SoftDeletes::class,
      class_uses_recursive($model)
    );
  }

  /**
   * Supprime tous les fichiers associés au modèle
   */
  protected static function deleteModelFiles($model): void
  {
    foreach ($model->getFileFields() as $field) {
      $path = $model->{$field} ?? null;
      if ($path) {
        static::deleteFile($path, $model->getFileDisks());
      }
    }
  }

  /**
   * Récupère les champs du modèle qui sont considérés comme des fichiers
   */
  protected function getFileFields(): array
  {
    return $this->fileFields ?? [];
  }

  /**
   * Récupère la liste des disques à fouiller pour supprimer les fichiers
   */
  protected function getFileDisks(): array
  {
    // Par défaut : 'public' puis 'local'
    return $this->fileDisks ?? ['public', 'local'];
  }

  /**
   * Supprime un fichier sur tous les disques spécifiés
   */
  protected static function deleteFile(string $path, array $disks): void
  {
    foreach ($disks as $disk) {
      if (Storage::disk($disk)->exists($path)) {
        Storage::disk($disk)->delete($path);
        break;
      }
    }
  }
}
