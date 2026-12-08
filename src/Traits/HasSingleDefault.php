<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Garantit qu'un seul élément par groupe porte l'indicateur « par défaut »
 * (adresse principale d'un client, moyen de paiement favori, CV par défaut...).
 *
 * Propriétés optionnelles du modèle :
 * - string $defaultFlagColumn   Colonne booléenne (défaut : 'is_default').
 * - array  $defaultFlagGroups   Colonnes délimitant le groupe (ex. ['user_id']).
 * - bool   $alwaysHaveDefault   Le premier élément d'un groupe devient le défaut, et un
 *                               autre est promu quand le défaut est supprimé (défaut : true).
 */
trait HasSingleDefault
{
    public static function bootHasSingleDefault(): void
    {
        static::creating(function (Model $model): void {
            $column = $model->getDefaultFlagColumn();

            if ($model->shouldAlwaysHaveDefault() && ! $model->getAttribute($column)
                && ! $model->defaultFlagQuery()->where($column, true)->exists()) {
                $model->setAttribute($column, true);
            }
        });

        static::saved(function (Model $model): void {
            $column = $model->getDefaultFlagColumn();

            if ($model->getAttribute($column) && $model->isDirty([$column, ...$model->getDefaultFlagGroups()])) {
                $model->defaultFlagQuery()
                    ->whereKeyNot($model->getKey())
                    ->where($column, true)
                    ->update([$column => false]);
            }
        });

        static::deleted(function (Model $model): void {
            if ($model->shouldAlwaysHaveDefault() && $model->getAttribute($model->getDefaultFlagColumn())) {
                $model->promoteNextDefault();
            }
        });
    }

    public function initializeHasSingleDefault(): void
    {
        if (! isset($this->casts[$this->getDefaultFlagColumn()])) {
            $this->mergeCasts([$this->getDefaultFlagColumn() => 'boolean']);
        }
    }

    /**
     * Fait de cet élément le défaut de son groupe.
     */
    public function makeDefault(): bool
    {
        return $this->forceFill([$this->getDefaultFlagColumn() => true])->save();
    }

    public function isDefault(): bool
    {
        return (bool) $this->getAttribute($this->getDefaultFlagColumn());
    }

    /**
     * Portée : uniquement les éléments par défaut.
     */
    public function scopeOnlyDefault(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn($this->getDefaultFlagColumn()), true);
    }

    /**
     * Élément par défaut d'un groupe, ex. Address::defaultFor(['user_id' => 1]).
     *
     * @param  array<string, mixed>  $group
     */
    public static function defaultFor(array $group = []): ?static
    {
        return static::query()->where($group)->onlyDefault()->first();
    }

    /**
     * Promeut le plus ancien élément restant du groupe.
     */
    protected function promoteNextDefault(): void
    {
        $next = $this->defaultFlagQuery()->whereKeyNot($this->getKey())->orderBy($this->getKeyName())->first();

        $next?->forceFill([$this->getDefaultFlagColumn() => true])->saveQuietly();
    }

    protected function defaultFlagQuery(): Builder
    {
        $query = $this->newQuery();

        foreach ($this->getDefaultFlagGroups() as $group) {
            $value = $this->getAttribute($group);
            $value === null ? $query->whereNull($group) : $query->where($group, $value);
        }

        return $query;
    }

    public function getDefaultFlagColumn(): string
    {
        return property_exists($this, 'defaultFlagColumn') ? $this->defaultFlagColumn : 'is_default';
    }

    /**
     * @return array<int, string>
     */
    public function getDefaultFlagGroups(): array
    {
        return property_exists($this, 'defaultFlagGroups') ? (array) $this->defaultFlagGroups : [];
    }

    public function shouldAlwaysHaveDefault(): bool
    {
        return property_exists($this, 'alwaysHaveDefault') ? (bool) $this->alwaysHaveDefault : true;
    }
}
