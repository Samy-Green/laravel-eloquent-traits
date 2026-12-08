<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Attribue une référence lisible et séquentielle à la création :
 * INV-2026-00001, CMD-000042, DEV-2026-12-0007...
 *
 * Propriétés optionnelles du modèle :
 * - string $referenceColumn   Colonne (défaut : 'reference').
 * - string $referenceFormat   Gabarit terminé par {seq} (défaut : '{Y}-{seq}').
 *                             Jetons : {Y} {y} {m} {d} {seq} ; tout autre texte est conservé.
 * - int    $referencePadding  Nombre de chiffres de la séquence (défaut : 5).
 * - array  $referenceScopes   Colonnes délimitant la séquence (ex. ['company_id']).
 *
 * La séquence repart à 1 dès que la partie précédant {seq} change
 * (ex. chaque année avec '{Y}-{seq}').
 *
 * SGBD : SQLite, MySQL/MariaDB et PostgreSQL (fonctions SUBSTR / LENGTH).
 *
 * Concurrence : la lecture du dernier numéro est verrouillée (FOR UPDATE)
 * sur les SGBD qui le permettent ; créez vos enregistrements dans une
 * transaction et ajoutez un index unique sur la colonne.
 */
trait HasSequentialReference
{
    public static function bootHasSequentialReference(): void
    {
        static::creating(function (Model $model): void {
            $column = $model->getReferenceColumn();

            if (blank($model->getAttribute($column))) {
                $model->setAttribute($column, $model->nextReference());
            }
        });
    }

    /**
     * Calcule la prochaine référence disponible.
     */
    public function nextReference(): string
    {
        $prefix = $this->getReferencePrefix();
        $column = $this->getReferenceColumn();

        $query = $this->newQueryWithoutScopes();
        $wrapped = $query->getQuery()->getGrammar()->wrap($column);

        // SUBSTR plutôt que LIKE : aucun caractère du préfixe n'est interprété comme joker.
        $query->whereRaw("SUBSTR({$wrapped}, 1, ?) = ?", [mb_strlen($prefix), $prefix]);

        foreach ($this->getReferenceScopes() as $scope) {
            $query->where($scope, $this->getAttribute($scope));
        }

        // Tri par longueur puis valeur : correct même au-delà du remplissage prévu.
        $last = $query->lockForUpdate()
            ->orderByRaw("LENGTH({$wrapped}) DESC")
            ->orderByDesc($column)
            ->value($column);

        $sequence = $last !== null ? ((int) mb_substr($last, mb_strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, $this->getReferencePadding(), '0', STR_PAD_LEFT);
    }

    /**
     * Partie fixe de la référence (tout ce qui précède {seq}), dates résolues.
     */
    public function getReferencePrefix(): string
    {
        $format = $this->getReferenceFormat();

        if (! str_ends_with($format, '{seq}')) {
            throw new InvalidArgumentException("Le format de référence [{$format}] doit se terminer par {seq}.");
        }

        $now = now();

        return strtr(substr($format, 0, -5), [
            '{Y}' => $now->format('Y'),
            '{y}' => $now->format('y'),
            '{m}' => $now->format('m'),
            '{d}' => $now->format('d'),
        ]);
    }

    public function getReferenceColumn(): string
    {
        return property_exists($this, 'referenceColumn') ? $this->referenceColumn : 'reference';
    }

    public function getReferenceFormat(): string
    {
        return property_exists($this, 'referenceFormat') ? $this->referenceFormat : '{Y}-{seq}';
    }

    public function getReferencePadding(): int
    {
        return property_exists($this, 'referencePadding') ? (int) $this->referencePadding : 5;
    }

    /**
     * @return array<int, string>
     */
    public function getReferenceScopes(): array
    {
        return property_exists($this, 'referenceScopes') ? (array) $this->referenceScopes : [];
    }

    /**
     * Retrouve un modèle par sa référence.
     */
    public static function findByReference(string $reference): ?static
    {
        return static::query()->where((new static)->getReferenceColumn(), $reference)->first();
    }
}
