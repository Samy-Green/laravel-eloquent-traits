<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Génère un slug unique à partir d'un ou plusieurs champs du modèle.
 *
 * Propriétés optionnelles du modèle :
 * - string|array $slugSourceField   Champ(s) source (défaut : 'name').
 * - string       $slugColumn        Colonne du slug (défaut : 'slug').
 * - string       $slugSeparator     Séparateur (défaut : '-').
 * - int|null     $slugMaxLength     Longueur maximale (défaut : null).
 * - bool         $slugRegenerateOnUpdate  Régénère quand la source change (défaut : true).
 * - array        $slugUniqueScopes  Colonnes délimitant l'unicité (ex. ['user_id']).
 *
 * Les propriétés ne sont PAS déclarées dans le trait : le modèle peut donc
 * les redéfinir librement sans conflit de composition PHP.
 */
trait GeneratesSlug
{
    public static function bootGeneratesSlug(): void
    {
        static::creating(function (Model $model): void {
            $model->generateSlugIfMissing();
        });

        static::updating(function (Model $model): void {
            $column = $model->getSlugColumn();

            // Slug vidé : on le régénère systématiquement.
            if (blank($model->getAttribute($column))) {
                $model->generateSlug();

                return;
            }

            // Source modifiée sans que le slug ait été fixé à la main.
            if ($model->shouldRegenerateSlugOnUpdate()
                && $model->isDirty($model->getSlugSourceFields())
                && ! $model->isDirty($column)) {
                $model->generateSlug();
            }
        });
    }

    /**
     * Génère le slug uniquement s'il est vide.
     */
    public function generateSlugIfMissing(): void
    {
        if (blank($this->getAttribute($this->getSlugColumn()))) {
            $this->generateSlug();
        }
    }

    /**
     * (Re)génère le slug depuis le(s) champ(s) source.
     */
    public function generateSlug(): void
    {
        $source = $this->getSlugSourceValue();

        if ($source === '') {
            return;
        }

        $this->setAttribute($this->getSlugColumn(), $this->generateUniqueSlug($source, $this->getSlugColumn()));
    }

    /**
     * Génère un slug unique (dans la table, corbeille comprise) pour une chaîne.
     */
    public function generateUniqueSlug(string $value, ?string $column = null): string
    {
        $column ??= $this->getSlugColumn();
        $separator = $this->getSlugSeparator();
        $maxLength = $this->getSlugMaxLength();

        $base = Str::slug($value, $separator);

        // Chaîne non translittérable (ex. idéogrammes) : repli sur un identifiant aléatoire.
        if ($base === '') {
            $base = Str::lower(Str::random(8));
        }

        if ($maxLength !== null) {
            $base = rtrim(Str::substr($base, 0, $maxLength), $separator);
        }

        // Une seule requête : on récupère tous les slugs déjà pris de la forme base / base-N.
        $taken = $this->newSlugUniquenessQuery($column)
            ->where(function ($query) use ($column, $base, $separator): void {
                $query->where($column, $base)->orWhere($column, 'like', $base.$separator.'%');
            })
            ->pluck($column)
            ->flip();

        if (! $taken->has($base)) {
            return $base;
        }

        for ($i = 2; ; $i++) {
            $suffix = $separator.$i;
            $candidate = $maxLength !== null
                ? rtrim(Str::substr($base, 0, $maxLength - strlen($suffix)), $separator).$suffix
                : $base.$suffix;

            if (! $taken->has($candidate) && ! $this->slugExists($candidate, $column)) {
                return $candidate;
            }
        }
    }

    /**
     * Requête de vérification d'unicité : sans portées globales (donc corbeille
     * incluse), hors modèle courant, restreinte aux colonnes de portée.
     */
    protected function newSlugUniquenessQuery(string $column)
    {
        $query = $this->newQueryWithoutScopes();

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        foreach ($this->getSlugUniqueScopes() as $scopeColumn) {
            $query->where($scopeColumn, $this->getAttribute($scopeColumn));
        }

        return $query;
    }

    protected function slugExists(string $slug, string $column): bool
    {
        return $this->newSlugUniquenessQuery($column)->where($column, $slug)->exists();
    }

    /**
     * Concatène les valeurs des champs source.
     */
    protected function getSlugSourceValue(): string
    {
        return trim(collect($this->getSlugSourceFields())
            ->map(fn (string $field) => (string) $this->getAttribute($field))
            ->filter(fn (string $value) => trim($value) !== '')
            ->implode(' '));
    }

    /**
     * @return array<int, string>
     */
    public function getSlugSourceFields(): array
    {
        return (array) (property_exists($this, 'slugSourceField') ? $this->slugSourceField : 'name');
    }

    /**
     * Rétrocompatibilité (0.x) : premier champ source.
     */
    public function getSlugSourceField(): string
    {
        return $this->getSlugSourceFields()[0];
    }

    public function getSlugColumn(): string
    {
        return property_exists($this, 'slugColumn') ? $this->slugColumn : 'slug';
    }

    public function getSlugSeparator(): string
    {
        return property_exists($this, 'slugSeparator') ? $this->slugSeparator : '-';
    }

    public function getSlugMaxLength(): ?int
    {
        return property_exists($this, 'slugMaxLength') ? $this->slugMaxLength : null;
    }

    public function shouldRegenerateSlugOnUpdate(): bool
    {
        return property_exists($this, 'slugRegenerateOnUpdate') ? (bool) $this->slugRegenerateOnUpdate : true;
    }

    /**
     * @return array<int, string>
     */
    public function getSlugUniqueScopes(): array
    {
        return property_exists($this, 'slugUniqueScopes') ? (array) $this->slugUniqueScopes : [];
    }

    /**
     * Portée : recherche par slug.
     */
    public function scopeWhereSlug($query, string $slug)
    {
        return $query->where($this->getSlugColumn(), $slug);
    }

    /**
     * Retrouve un modèle par son slug.
     */
    public static function findBySlug(string $slug): ?static
    {
        $instance = new static;

        return static::query()->where($instance->getSlugColumn(), $slug)->first();
    }

    /**
     * Retrouve un modèle par son slug ou lève ModelNotFoundException.
     */
    public static function findBySlugOrFail(string $slug): static
    {
        $instance = new static;

        return static::query()->where($instance->getSlugColumn(), $slug)->firstOrFail();
    }
}
