<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Propage la suppression (et la restauration) aux relations enfants.
 *
 * Propriété du modèle :
 * - array $cascadeDeletes  Noms des relations HasOne / HasMany / MorphOne / MorphMany.
 *
 * - Soft delete du parent : chaque enfant utilisant SoftDeletes est supprimé
 *   via Eloquent (événements déclenchés, cascades imbriquées comprises) ;
 *   les enfants sans SoftDeletes sont conservés.
 * - Suppression définitive du parent : les enfants sont supprimés
 *   définitivement AVANT lui (respect des clés étrangères).
 * - Restauration du parent : seuls les enfants supprimés en même temps
 *   que lui (ou après) sont restaurés.
 */
trait CascadesSoftDeletes
{
    /**
     * Date de suppression du parent mémorisée au moment de sa restauration.
     */
    protected mixed $cascadeRestoreSince = null;

    public static function bootCascadesSoftDeletes(): void
    {
        static::deleting(function (Model $model): void {
            if ($model->isHardDeletingForCascade()) {
                $model->cascadeDeleteChildren(force: true);
            }
        });

        static::deleted(function (Model $model): void {
            if (! $model->isHardDeletingForCascade()) {
                $model->cascadeDeleteChildren(force: false);
            }
        });

        if (method_exists(static::class, 'restored')) {
            static::restoring(function (Model $model): void {
                $model->cascadeRestoreSince = $model->getAttribute($model->getDeletedAtColumn());
            });

            static::restored(function (Model $model): void {
                $model->cascadeRestoreChildren();
            });
        }
    }

    protected function isHardDeletingForCascade(): bool
    {
        return ! method_exists($this, 'isForceDeleting') || $this->isForceDeleting();
    }

    protected function cascadeDeleteChildren(bool $force): void
    {
        foreach ($this->getCascadeDeleteRelations() as $relation) {
            $query = $this->cascadeRelation($relation);
            $childSoftDeletes = method_exists($query->getRelated(), 'restore');

            // Soft delete du parent : un enfant sans SoftDeletes est conservé
            // (sa suppression serait définitive alors que le parent est restaurable).
            if (! $force && ! $childSoftDeletes) {
                continue;
            }

            foreach ($query->get() as $child) {
                $force && $childSoftDeletes ? $child->forceDelete() : $child->delete();
            }
        }
    }

    protected function cascadeRestoreChildren(): void
    {
        $since = $this->cascadeRestoreSince;
        $this->cascadeRestoreSince = null;

        foreach ($this->getCascadeDeleteRelations() as $relation) {
            $query = $this->cascadeRelation($relation);
            $child = $query->getRelated();

            if (! method_exists($child, 'restore')) {
                continue;
            }

            $query = $query->onlyTrashed();

            if ($since !== null) {
                $query->where($child->qualifyColumn($child->getDeletedAtColumn()), '>=', Carbon::parse($since));
            }

            foreach ($query->get() as $trashed) {
                $trashed->restore();
            }
        }
    }

    protected function cascadeRelation(string $name): HasOneOrMany
    {
        if (! method_exists($this, $name)) {
            throw new LogicException(sprintf('La relation [%s] n\'existe pas sur [%s].', $name, static::class));
        }

        $relation = $this->{$name}();

        if (! $relation instanceof HasOneOrMany) {
            throw new LogicException(sprintf(
                'La relation [%s] de [%s] doit être de type HasOne, HasMany, MorphOne ou MorphMany pour être supprimée en cascade.',
                $name,
                static::class,
            ));
        }

        return $relation;
    }

    /**
     * @return array<int, string>
     */
    public function getCascadeDeleteRelations(): array
    {
        return property_exists($this, 'cascadeDeletes') ? (array) $this->cascadeDeletes : [];
    }
}
