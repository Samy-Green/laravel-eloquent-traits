<?php

namespace EloquentTraits\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Portée globale optionnelle de HasActiveState : masque les éléments inactifs.
 * Ajoute les macros withInactive() et onlyInactive().
 */
class ActiveScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! $model->shouldHideInactiveByDefault()) {
            return;
        }

        $builder->where($model->qualifyColumn($model->getActiveColumn()), true);
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withInactive', fn (Builder $builder) => $builder->withoutGlobalScope($this));

        $builder->macro('onlyInactive', function (Builder $builder) {
            $model = $builder->getModel();

            return $builder->withoutGlobalScope($this)
                ->where($model->qualifyColumn($model->getActiveColumn()), false);
        });
    }
}
