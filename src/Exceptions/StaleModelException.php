<?php

namespace EloquentTraits\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Levée quand un modèle a été modifié par ailleurs depuis sa lecture
 * (verrouillage optimiste, voir HasOptimisticLocking).
 */
class StaleModelException extends RuntimeException
{
    public function __construct(public readonly Model $model, public readonly mixed $expectedVersion)
    {
        parent::__construct(sprintf(
            'Le modèle [%s] #%s a été modifié par ailleurs (version attendue : %s).',
            $model::class,
            (string) $model->getKey(),
            (string) $expectedVersion,
        ));
    }
}
