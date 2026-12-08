<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Recherche plein texte simple sur plusieurs colonnes, relations comprises.
 *
 * Propriété du modèle :
 * - array $searchable  Colonnes recherchées ; notation pointée pour les relations
 *                      (ex. ['title', 'body', 'author.name', 'tags.label']).
 *
 * Chaque mot du terme doit apparaître dans au moins une colonne (ET entre
 * les mots, OU entre les colonnes). Insensible à la casse, y compris sous
 * PostgreSQL (ILIKE). Les jokers % et _ saisis sont traités littéralement.
 */
trait Searchable
{
    /**
     * @param  array<int, string>|null  $columns  Colonnes à utiliser à la place de $searchable.
     */
    public function scopeSearch(Builder $query, ?string $term, ?array $columns = null): Builder
    {
        $words = $this->splitSearchTerm($term);

        if ($words === []) {
            return $query;
        }

        $columns ??= $this->getSearchableColumns();
        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        foreach ($words as $word) {
            // Échappement par « ! » : seul caractère d'échappement portable
            // entre SQLite, MySQL et PostgreSQL.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';

            $query->where(function (Builder $group) use ($columns, $pattern, $operator): void {
                foreach ($columns as $column) {
                    if (str_contains($column, '.')) {
                        $relation = Str::beforeLast($column, '.');
                        $field = Str::afterLast($column, '.');

                        $group->orWhereHas($relation, function (Builder $related) use ($field, $pattern, $operator): void {
                            $related->whereRaw($this->searchLikeClause($related, $field, $operator), [$pattern]);
                        });
                    } else {
                        $group->orWhereRaw($this->searchLikeClause($group, $column, $operator), [$pattern]);
                    }
                }
            });
        }

        return $query;
    }

    protected function searchLikeClause(Builder $query, string $column, string $operator): string
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($query->getModel()->qualifyColumn($column));

        return "{$wrapped} {$operator} ? ESCAPE '!'";
    }

    /**
     * @return array<int, string>
     */
    protected function splitSearchTerm(?string $term): array
    {
        if ($term === null) {
            return [];
        }

        // Les expressions entre guillemets sont conservées telles quelles.
        preg_match_all('/"([^"]+)"|(\S+)/u', $term, $matches, PREG_SET_ORDER);

        return array_values(array_filter(array_map(
            fn (array $match) => trim($match[1] !== '' ? $match[1] : ($match[2] ?? '')),
            $matches,
        ), fn (string $word) => $word !== ''));
    }

    /**
     * @return array<int, string>
     */
    public function getSearchableColumns(): array
    {
        return property_exists($this, 'searchable') ? (array) $this->searchable : [];
    }
}
