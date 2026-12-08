<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Gère un ordre manuel (glisser-déposer, listes triables), éventuellement
 * par groupe (ex. les sections d'un même portfolio).
 *
 * Propriétés optionnelles du modèle :
 * - string $positionColumn  Colonne (défaut : 'position'). Les positions commencent à 1.
 * - array  $positionGroups  Colonnes délimitant les groupes (ex. ['portfolio_id']).
 *
 * Comportement automatique :
 * - création sans position : ajout en fin de groupe ;
 * - changement de groupe : déplacement en fin du nouveau groupe, trou refermé dans l'ancien ;
 * - suppression : les éléments suivants remontent d'un cran.
 *
 * Les décalages des autres éléments se font par requêtes groupées, sans
 * déclencher d'événements Eloquent.
 */
trait HasPosition
{
    public static function bootHasPosition(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->getAttribute($model->getPositionColumn()))) {
                $model->setAttribute($model->getPositionColumn(), $model->getMaxPosition() + 1);
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty($model->getPositionGroups())) {
                $model->setAttribute($model->getPositionColumn(), $model->getMaxPosition() + 1);
            }
        });

        static::updated(function (Model $model): void {
            if ($model->wasChanged($model->getPositionGroups())) {
                $original = [];

                foreach ($model->getPositionGroups() as $group) {
                    $original[$group] = $model->getRawOriginal($group);
                }

                $model->positionQuery($original)
                    ->where($model->getPositionColumn(), '>', (int) $model->getRawOriginal($model->getPositionColumn()))
                    ->decrement($model->getPositionColumn());
            }
        });

        static::deleted(function (Model $model): void {
            // Un soft delete garde sa place : seul un retrait définitif referme le trou.
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->positionQuery()
                ->where($model->getPositionColumn(), '>', (int) $model->getAttribute($model->getPositionColumn()))
                ->decrement($model->getPositionColumn());
        });
    }

    /**
     * Portée : tri par position croissante.
     */
    public function scopeOrdered(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy($this->getPositionColumn(), $direction);
    }

    /**
     * Déplace l'élément à une position donnée (bornée au groupe).
     */
    public function moveTo(int $position): static
    {
        $column = $this->getPositionColumn();
        $current = (int) $this->getAttribute($column);
        $position = max(1, min($position, $this->getMaxPosition()));

        if ($position === $current) {
            return $this;
        }

        $this->getConnection()->transaction(function () use ($column, $current, $position): void {
            $others = $this->positionQuery()->whereKeyNot($this->getKey());

            if ($position < $current) {
                $others->whereBetween($column, [$position, $current - 1])->increment($column);
            } else {
                $others->whereBetween($column, [$current + 1, $position])->decrement($column);
            }

            $this->newQueryWithoutScopes()->whereKey($this->getKey())->update([$column => $position]);
        });

        $this->setAttribute($column, $position);
        $this->syncOriginalAttribute($column);

        return $this;
    }

    public function moveUp(): static
    {
        return $this->moveTo((int) $this->getAttribute($this->getPositionColumn()) - 1);
    }

    public function moveDown(): static
    {
        return $this->moveTo((int) $this->getAttribute($this->getPositionColumn()) + 1);
    }

    public function moveToStart(): static
    {
        return $this->moveTo(1);
    }

    public function moveToEnd(): static
    {
        return $this->moveTo($this->getMaxPosition());
    }

    public function isFirst(): bool
    {
        return (int) $this->getAttribute($this->getPositionColumn()) === 1;
    }

    public function isLast(): bool
    {
        return (int) $this->getAttribute($this->getPositionColumn()) === $this->getMaxPosition();
    }

    /**
     * Échange la position avec un autre élément.
     */
    public function swapPositionWith(Model $other): static
    {
        $column = $this->getPositionColumn();
        $mine = $this->getAttribute($column);
        $theirs = $other->getAttribute($column);

        $this->getConnection()->transaction(function () use ($other, $column, $mine, $theirs): void {
            $this->newQueryWithoutScopes()->whereKey($this->getKey())->update([$column => $theirs]);
            $other->newQueryWithoutScopes()->whereKey($other->getKey())->update([$column => $mine]);
        });

        $this->setAttribute($column, $theirs)->syncOriginalAttribute($column);
        $other->setAttribute($column, $mine)->syncOriginalAttribute($column);

        return $this;
    }

    /**
     * Réordonne d'un coup les éléments selon la liste d'identifiants fournie.
     *
     * @param  array<int, mixed>  $ids
     */
    public static function setNewOrder(array $ids, int $start = 1): void
    {
        $instance = new static;
        $column = $instance->getPositionColumn();

        $instance->getConnection()->transaction(function () use ($ids, $start, $instance, $column): void {
            foreach (array_values($ids) as $index => $id) {
                $instance->newQueryWithoutScopes()->whereKey($id)->update([$column => $start + $index]);
            }
        });
    }

    /**
     * Plus grande position du groupe courant (0 si vide).
     */
    public function getMaxPosition(): int
    {
        return (int) $this->positionQuery()->max($this->getPositionColumn());
    }

    /**
     * Requête limitée au groupe (valeurs courantes ou fournies).
     *
     * @param  array<string, mixed>|null  $groupValues
     */
    public function positionQuery(?array $groupValues = null): Builder
    {
        $query = $this->newQuery();

        foreach ($this->getPositionGroups() as $group) {
            $value = $groupValues !== null ? ($groupValues[$group] ?? null) : $this->getAttribute($group);
            $value === null ? $query->whereNull($group) : $query->where($group, $value);
        }

        return $query;
    }

    public function getPositionColumn(): string
    {
        return property_exists($this, 'positionColumn') ? $this->positionColumn : 'position';
    }

    /**
     * @return array<int, string>
     */
    public function getPositionGroups(): array
    {
        return property_exists($this, 'positionGroups') ? (array) $this->positionGroups : [];
    }
}
