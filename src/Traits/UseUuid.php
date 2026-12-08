<?php

namespace EloquentTraits\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Clé primaire UUID générée automatiquement.
 *
 * Propriétés optionnelles du modèle :
 * - string $uuidVersion  'v4' (défaut), 'v7' ou 'ordered' (triable dans le temps).
 * - bool   $generateUuidOnInstantiation  Génère l'UUID dès l'instanciation (défaut : true).
 */
trait UseUuid
{
    /**
     * Génère l'UUID dès la construction pour qu'il soit disponible avant
     * l'enregistrement (ex. pour nommer des fichiers).
     */
    public function initializeUseUuid(): void
    {
        if ($this->shouldGenerateUuidOnInstantiation() && blank($this->getKey())) {
            $this->attributes[$this->getKeyName()] = $this->newUniqueUuid();
        }
    }

    public static function bootUseUuid(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->getKey())) {
                $model->setAttribute($model->getKeyName(), $model->newUniqueUuid());
            }
        });
    }

    /**
     * Produit un nouvel UUID selon la version configurée.
     */
    public function newUniqueUuid(): string
    {
        $version = property_exists($this, 'uuidVersion') ? strtolower((string) $this->uuidVersion) : 'v4';

        return match ($version) {
            'ordered' => (string) Str::orderedUuid(),
            'v7', '7' => method_exists(Str::class, 'uuid7') ? (string) Str::uuid7() : (string) Str::orderedUuid(),
            default => (string) Str::uuid(),
        };
    }

    protected function shouldGenerateUuidOnInstantiation(): bool
    {
        return property_exists($this, 'generateUuidOnInstantiation')
            ? (bool) $this->generateUuidOnInstantiation
            : true;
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
