<?php

namespace Vendor\EloquentTraits\Traits;

use Illuminate\Support\Str;

trait UseUuid
{
    /**
     * Initialise le trait au moment de la construction du modèle.
     * Le nom de la méthode doit être initialize + NomDuTrait (en CamelCase).
     *
     * @return void
     */
    protected function initializeUseUuid(): void
    {
        if (! $this->getKey()) {
            $this->attributes[$this->getKeyName()] = (string) Str::uuid();
        }
    }

    protected static function bootUseUuid(): void
    {
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }
}
