<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Scopes\ActiveScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gère un indicateur booléen « actif / inactif ».
 *
 * Propriétés optionnelles du modèle :
 * - string $activeColumn         Colonne (défaut : 'is_active').
 * - bool   $hideInactiveByDefault  Ajoute une portée globale masquant les inactifs,
 *                                 contournable par withInactive() / onlyInactive() (défaut : false).
 */
trait HasActiveState
{
    public static function bootHasActiveState(): void
    {
        // La portée est toujours enregistrée (pour ses macros) mais ne filtre
        // que si le modèle active $hideInactiveByDefault.
        static::addGlobalScope(new ActiveScope);
    }

    public function initializeHasActiveState(): void
    {
        if (! isset($this->casts[$this->getActiveColumn()])) {
            $this->mergeCasts([$this->getActiveColumn() => 'boolean']);
        }
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn($this->getActiveColumn()), true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->withoutGlobalScope(ActiveScope::class)
            ->where($this->qualifyColumn($this->getActiveColumn()), false);
    }

    public function isActive(): bool
    {
        return (bool) $this->getAttribute($this->getActiveColumn());
    }

    public function isInactive(): bool
    {
        return ! $this->isActive();
    }

    public function activate(): bool
    {
        return $this->forceFill([$this->getActiveColumn() => true])->save();
    }

    public function deactivate(): bool
    {
        return $this->forceFill([$this->getActiveColumn() => false])->save();
    }

    public function toggleActive(): bool
    {
        return $this->isActive() ? $this->deactivate() : $this->activate();
    }

    public function getActiveColumn(): string
    {
        return property_exists($this, 'activeColumn') ? $this->activeColumn : 'is_active';
    }

    public function shouldHideInactiveByDefault(): bool
    {
        return property_exists($this, 'hideInactiveByDefault') && (bool) $this->hideInactiveByDefault;
    }
}
