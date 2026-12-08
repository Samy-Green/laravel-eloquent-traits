<?php

namespace EloquentTraits\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Levée quand on tente de modifier un attribut déclaré immuable.
 */
class ImmutableAttributeException extends LogicException
{
    /**
     * @param  array<int, string>  $attributes
     */
    public function __construct(public readonly Model $model, public readonly array $attributes)
    {
        parent::__construct(sprintf(
            'Les attributs [%s] du modèle [%s] sont immuables et ne peuvent pas être modifiés.',
            implode(', ', $attributes),
            $model::class,
        ));
    }
}
