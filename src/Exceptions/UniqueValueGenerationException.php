<?php

namespace EloquentTraits\Exceptions;

use RuntimeException;

/**
 * Levée quand aucune valeur unique n'a pu être générée après le nombre
 * maximal de tentatives (jeton, référence...).
 */
class UniqueValueGenerationException extends RuntimeException
{
    public static function for(string $model, string $column, int $attempts): self
    {
        return new self(sprintf(
            'Impossible de générer une valeur unique pour [%s.%s] après %d tentatives.',
            $model,
            $column,
            $attempts,
        ));
    }
}
