<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Support\Images;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Supprime les fichiers référencés par le modèle :
 * - à la suppression définitive (pas lors d'un soft delete) ;
 * - à la mise à jour, pour l'ancien fichier d'un champ modifié.
 *
 * Les suppressions physiques ont lieu après validation de la transaction
 * en cours : un rollback ne fait donc jamais perdre de fichier.
 *
 * Propriétés optionnelles du modèle :
 * - array $fileFields              Champs contenant des chemins (défaut : []).
 * - array $fileDisks               Disques parcourus (défaut : config 'files.disks').
 * - bool  $deleteFilesOnAllDisks   Supprime sur tous les disques plutôt que sur le premier trouvé (défaut : false).
 * - bool  $deleteReplacedFiles     Supprime l'ancien fichier à la mise à jour (défaut : true).
 */
trait DeletesFilesOnModel
{
    public static function bootDeletesFilesOnModel(): void
    {
        static::deleted(function (Model $model): void {
            // Avec SoftDeletes, seul un forceDelete supprime les fichiers.
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->deleteFiles();
        });

        static::updated(function (Model $model): void {
            if (! $model->shouldDeleteReplacedFiles()) {
                return;
            }

            foreach ($model->getFileFields() as $field) {
                if (! $model->wasChanged($field)) {
                    continue;
                }

                $oldPath = $model->getRawOriginal($field);

                // On ne supprime pas un fichier encore référencé par un autre champ.
                if ($oldPath && ! in_array($oldPath, $model->currentFilePaths(), true)) {
                    $model->deleteStoredFile($oldPath);
                }
            }
        });
    }

    /**
     * Supprime les fichiers des champs donnés (tous les champs fichiers par défaut).
     *
     * @param  array<int, string>|null  $fields
     */
    public function deleteFiles(?array $fields = null): void
    {
        foreach ($fields ?? $this->getFileFields() as $field) {
            $path = $this->getAttribute($field);

            if (is_string($path) && $path !== '') {
                $this->deleteStoredFile($path);
            }
        }
    }

    /**
     * Supprime un fichier sur les disques configurés, après validation de la transaction.
     */
    public function deleteStoredFile(string $path): void
    {
        if (Images::isRemote($path)) {
            return;
        }

        $disks = $this->getFileDisks();
        $allDisks = $this->shouldDeleteFilesOnAllDisks();

        $this->getConnection()->afterCommit(function () use ($path, $disks, $allDisks): void {
            foreach ($disks as $disk) {
                $storage = Storage::disk($disk);

                if ($storage->exists($path)) {
                    $storage->delete($path);

                    if (! $allDisks) {
                        break;
                    }
                }
            }
        });
    }

    /**
     * Chemins actuellement référencés par les champs fichiers.
     *
     * @return array<int, string>
     */
    protected function currentFilePaths(): array
    {
        return array_values(array_filter(array_map(
            fn (string $field) => $this->getAttribute($field),
            $this->getFileFields(),
        ), 'is_string'));
    }

    /**
     * @return array<int, string>
     */
    public function getFileFields(): array
    {
        return property_exists($this, 'fileFields') ? (array) $this->fileFields : [];
    }

    /**
     * @return array<int, string>
     */
    public function getFileDisks(): array
    {
        return property_exists($this, 'fileDisks')
            ? (array) $this->fileDisks
            : (array) config('eloquent-traits.files.disks', ['public', 'local']);
    }

    protected function shouldDeleteFilesOnAllDisks(): bool
    {
        return property_exists($this, 'deleteFilesOnAllDisks') && (bool) $this->deleteFilesOnAllDisks;
    }

    public function shouldDeleteReplacedFiles(): bool
    {
        return property_exists($this, 'deleteReplacedFiles') ? (bool) $this->deleteReplacedFiles : true;
    }
}
