<?php

namespace EloquentTraits\Traits;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Publication datée : brouillon, programmé ou publié, selon une colonne
 * de date (null = brouillon, futur = programmé, passé = publié).
 *
 * Propriété optionnelle du modèle :
 * - string $publishedAtColumn  Colonne (défaut : 'published_at').
 */
trait HasPublication
{
    public function initializeHasPublication(): void
    {
        if (! isset($this->casts[$this->getPublishedAtColumn()])) {
            $this->mergeCasts([$this->getPublishedAtColumn() => 'datetime']);
        }
    }

    /**
     * Éléments publiés (date passée ou présente).
     */
    public function scopePublished(Builder $query): Builder
    {
        $column = $this->qualifyColumn($this->getPublishedAtColumn());

        return $query->whereNotNull($column)->where($column, '<=', now());
    }

    /**
     * Éléments non visibles : brouillons et programmés.
     */
    public function scopeUnpublished(Builder $query): Builder
    {
        $column = $this->qualifyColumn($this->getPublishedAtColumn());

        return $query->where(fn (Builder $q) => $q->whereNull($column)->orWhere($column, '>', now()));
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn($this->getPublishedAtColumn()), '>', now());
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn($this->getPublishedAtColumn()));
    }

    /**
     * Publie maintenant, ou programme à la date donnée.
     */
    public function publish(?DateTimeInterface $at = null): bool
    {
        return $this->forceFill([$this->getPublishedAtColumn() => $at ?? now()])->save();
    }

    /**
     * Repasse en brouillon.
     */
    public function unpublish(): bool
    {
        return $this->forceFill([$this->getPublishedAtColumn() => null])->save();
    }

    public function isPublished(): bool
    {
        $date = $this->getAttribute($this->getPublishedAtColumn());

        return $date !== null && $date->lte(now());
    }

    public function isScheduled(): bool
    {
        $date = $this->getAttribute($this->getPublishedAtColumn());

        return $date !== null && $date->isFuture();
    }

    public function isDraft(): bool
    {
        return $this->getAttribute($this->getPublishedAtColumn()) === null;
    }

    public function getPublishedAtColumn(): string
    {
        return property_exists($this, 'publishedAtColumn') ? $this->publishedAtColumn : 'published_at';
    }
}
