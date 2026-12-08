<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Renseigne automatiquement l'auteur de la création, de la dernière
 * modification et (avec SoftDeletes) de la suppression.
 *
 * Propriétés optionnelles du modèle (null désactive la colonne) :
 * - string|null $createdByColumn  (défaut : 'created_by')
 * - string|null $updatedByColumn  (défaut : 'updated_by')
 * - string|null $deletedByColumn  (défaut : 'deleted_by' si le modèle utilise SoftDeletes, sinon null)
 *
 * Sans utilisateur authentifié, les colonnes ne sont pas modifiées.
 * Garde et modèle utilisateur : config 'eloquent-traits.userstamps'.
 */
trait TracksUserstamps
{
    /**
     * Désactive temporairement l'horodatage d'auteur pour cette classe.
     */
    protected static bool $userstampsDisabled = false;

    public static function bootTracksUserstamps(): void
    {
        static::creating(function (Model $model): void {
            $userId = $model->resolveUserstampId();

            if ($userId === null) {
                return;
            }

            foreach ([$model->getCreatedByColumn(), $model->getUpdatedByColumn()] as $column) {
                if ($column !== null && blank($model->getAttribute($column))) {
                    $model->setAttribute($column, $userId);
                }
            }
        });

        static::updating(function (Model $model): void {
            $column = $model->getUpdatedByColumn();
            $userId = $model->resolveUserstampId();

            if ($column !== null && $userId !== null && ! $model->isDirty($column)) {
                $model->setAttribute($column, $userId);
            }
        });

        // Soft delete : SoftDeletes n'écrit que deleted_at, on complète par une requête dédiée.
        static::deleted(function (Model $model): void {
            $column = $model->getDeletedByColumn();
            $userId = $model->resolveUserstampId();

            if ($column === null || $userId === null
                || ! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                return;
            }

            $model->newQueryWithoutScopes()->whereKey($model->getKey())->update([$column => $userId]);
            $model->setAttribute($column, $userId);
            $model->syncOriginalAttribute($column);
        });

        if (method_exists(static::class, 'restoring')) {
            static::restoring(function (Model $model): void {
                if (($column = $model->getDeletedByColumn()) !== null) {
                    $model->setAttribute($column, null);
                }
            });
        }
    }

    /**
     * Exécute un traitement sans renseigner les auteurs.
     */
    public static function withoutUserstamps(callable $callback): mixed
    {
        $previous = static::$userstampsDisabled;
        static::$userstampsDisabled = true;

        try {
            return $callback();
        } finally {
            static::$userstampsDisabled = $previous;
        }
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo($this->getUserstampModel(), $this->getCreatedByColumn() ?? 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo($this->getUserstampModel(), $this->getUpdatedByColumn() ?? 'updated_by');
    }

    public function destroyer(): BelongsTo
    {
        return $this->belongsTo($this->getUserstampModel(), $this->getDeletedByColumn() ?? 'deleted_by');
    }

    /**
     * Identifiant de l'utilisateur courant (null si aucun ou si désactivé).
     */
    public function resolveUserstampId(): mixed
    {
        if (static::$userstampsDisabled) {
            return null;
        }

        return Auth::guard(config('eloquent-traits.userstamps.guard'))->id();
    }

    public function getCreatedByColumn(): ?string
    {
        return property_exists($this, 'createdByColumn') ? $this->createdByColumn : 'created_by';
    }

    public function getUpdatedByColumn(): ?string
    {
        return property_exists($this, 'updatedByColumn') ? $this->updatedByColumn : 'updated_by';
    }

    public function getDeletedByColumn(): ?string
    {
        if (property_exists($this, 'deletedByColumn')) {
            return $this->deletedByColumn;
        }

        return method_exists($this, 'getDeletedAtColumn') ? 'deleted_by' : null;
    }

    /**
     * @return class-string<Model>
     */
    protected function getUserstampModel(): string
    {
        return config('eloquent-traits.userstamps.user_model')
            ?? config('auth.providers.users.model')
            ?? 'App\\Models\\User';
    }
}
