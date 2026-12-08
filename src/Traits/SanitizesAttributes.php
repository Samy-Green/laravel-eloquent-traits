<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Nettoie les attributs texte avant chaque enregistrement.
 *
 * Par défaut : toutes les chaînes sont « trimées » et les chaînes vides
 * deviennent null (sauf les champs exclus, ex. mots de passe).
 *
 * Propriétés optionnelles du modèle :
 * - array $sanitize          Filtres par champ : ['email' => 'lower', 'name' => ['squish', 'title']]
 *                            ou sous forme de chaîne 'trim|lower'.
 * - bool  $sanitizeAllStrings  Applique trim + empty_to_null à toutes les chaînes (défaut : true).
 * - array $sanitizeExcept    Champs jamais nettoyés (défaut : ['password', 'password_confirmation', 'remember_token']).
 *
 * Filtres disponibles : trim, squish, lower, upper, title, ucfirst, strip_tags,
 * empty_to_null, digits, alpha_num, slug, nl2space.
 * Un filtre personnalisé « foo » peut être défini via une méthode sanitizeFoo(mixed $value): mixed.
 */
trait SanitizesAttributes
{
    public static function bootSanitizesAttributes(): void
    {
        static::saving(function (Model $model): void {
            $model->sanitizeAttributes();
        });
    }

    /**
     * Applique les filtres aux attributs modifiés.
     */
    public function sanitizeAttributes(): static
    {
        $except = $this->getSanitizeExcept();
        $rules = $this->getSanitizeRules();

        foreach (array_keys($this->getDirty()) as $key) {
            if (in_array($key, $except, true)) {
                continue;
            }

            $value = $this->getAttributes()[$key] ?? null;

            if (! is_string($value)) {
                continue;
            }

            $filters = $rules[$key] ?? [];

            if ($this->shouldSanitizeAllStrings()) {
                $filters = array_merge(['trim'], $filters, ['empty_to_null']);
            }

            if ($filters === []) {
                continue;
            }

            $this->attributes[$key] = $this->applySanitizers($value, array_unique($filters));
        }

        return $this;
    }

    /**
     * @param  array<int, string>  $filters
     */
    public function applySanitizers(mixed $value, array $filters): mixed
    {
        foreach ($filters as $filter) {
            if (! is_string($value)) {
                break;
            }

            $value = $this->applySanitizer($filter, $value);
        }

        return $value;
    }

    protected function applySanitizer(string $filter, string $value): mixed
    {
        $custom = 'sanitize'.Str::studly($filter);

        if (method_exists($this, $custom)) {
            return $this->{$custom}($value);
        }

        return match ($filter) {
            'trim' => trim($value),
            'squish' => Str::squish($value),
            'lower' => Str::lower($value),
            'upper' => Str::upper($value),
            'title' => Str::title($value),
            'ucfirst' => Str::ucfirst($value),
            'strip_tags' => strip_tags($value),
            'empty_to_null' => trim($value) === '' ? null : $value,
            'digits' => preg_replace('/\D+/', '', $value),
            'alpha_num' => preg_replace('/[^\pL\pN]+/u', '', $value),
            'slug' => Str::slug($value),
            'nl2space' => preg_replace('/\R+/u', ' ', $value),
            default => throw new InvalidArgumentException("Filtre de nettoyage inconnu [{$filter}]."),
        };
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function getSanitizeRules(): array
    {
        $rules = property_exists($this, 'sanitize') ? (array) $this->sanitize : [];

        return array_map(
            fn (string|array $filters) => is_string($filters) ? explode('|', $filters) : $filters,
            $rules,
        );
    }

    protected function shouldSanitizeAllStrings(): bool
    {
        return property_exists($this, 'sanitizeAllStrings') ? (bool) $this->sanitizeAllStrings : true;
    }

    /**
     * @return array<int, string>
     */
    protected function getSanitizeExcept(): array
    {
        return property_exists($this, 'sanitizeExcept')
            ? (array) $this->sanitizeExcept
            : ['password', 'password_confirmation', 'remember_token'];
    }
}
