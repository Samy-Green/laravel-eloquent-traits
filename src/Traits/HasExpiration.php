<?php

namespace EloquentTraits\Traits;

use Carbon\CarbonInterval;
use DateInterval;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Date d'expiration (invitations, liens temporaires, offres limitées...).
 * Une date null signifie « n'expire jamais ».
 *
 * Propriété optionnelle du modèle :
 * - string $expiresAtColumn  Colonne (défaut : 'expires_at').
 */
trait HasExpiration
{
    public function initializeHasExpiration(): void
    {
        if (! isset($this->casts[$this->getExpiresAtColumn()])) {
            $this->mergeCasts([$this->getExpiresAtColumn() => 'datetime']);
        }
    }

    public function scopeExpired(Builder $query): Builder
    {
        $column = $this->qualifyColumn($this->getExpiresAtColumn());

        return $query->whereNotNull($column)->where($column, '<=', now());
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        $column = $this->qualifyColumn($this->getExpiresAtColumn());

        return $query->where(fn (Builder $q) => $q->whereNull($column)->orWhere($column, '>', now()));
    }

    /**
     * Éléments encore valides qui expirent dans l'intervalle donné.
     */
    public function scopeExpiringWithin(Builder $query, DateInterval|int|string $interval): Builder
    {
        $column = $this->qualifyColumn($this->getExpiresAtColumn());

        return $query->where($column, '>', now())
            ->where($column, '<=', now()->add($this->toInterval($interval)));
    }

    public function isExpired(): bool
    {
        $date = $this->getAttribute($this->getExpiresAtColumn());

        return $date !== null && $date->lte(now());
    }

    public function neverExpires(): bool
    {
        return $this->getAttribute($this->getExpiresAtColumn()) === null;
    }

    /**
     * Expire immédiatement.
     */
    public function expire(): bool
    {
        return $this->forceFill([$this->getExpiresAtColumn() => now()])->save();
    }

    /**
     * Fixe l'expiration : date absolue, intervalle, nombre de secondes ou
     * expression ('7 days'). Null supprime l'expiration.
     */
    public function expireAt(DateTimeInterface|DateInterval|int|string|null $when): bool
    {
        $date = match (true) {
            $when === null, $when instanceof DateTimeInterface => $when,
            default => now()->add($this->toInterval($when)),
        };

        return $this->forceFill([$this->getExpiresAtColumn() => $date])->save();
    }

    /**
     * Prolonge l'expiration (à partir de l'échéance actuelle, ou de maintenant si déjà expiré).
     */
    public function extendExpiration(DateInterval|int|string $interval): bool
    {
        $current = $this->getAttribute($this->getExpiresAtColumn());
        $base = $current !== null && $current->isFuture() ? $current->copy() : now();

        return $this->forceFill([$this->getExpiresAtColumn() => $base->add($this->toInterval($interval))])->save();
    }

    /**
     * Temps restant avant expiration (null si jamais ; intervalle nul si déjà expiré).
     */
    public function timeUntilExpiration(): ?CarbonInterval
    {
        $date = $this->getAttribute($this->getExpiresAtColumn());

        if ($date === null) {
            return null;
        }

        return $date->isFuture() ? now()->diffAsCarbonInterval($date) : CarbonInterval::seconds(0);
    }

    /**
     * Supprime les éléments expirés (soft delete si le modèle l'utilise).
     * Renvoie le nombre d'éléments supprimés.
     */
    public static function deleteExpired(): int
    {
        return static::query()->expired()->delete();
    }

    public function getExpiresAtColumn(): string
    {
        return property_exists($this, 'expiresAtColumn') ? $this->expiresAtColumn : 'expires_at';
    }

    protected function toInterval(DateInterval|int|string $interval): DateInterval
    {
        return match (true) {
            $interval instanceof DateInterval => $interval,
            is_int($interval) => CarbonInterval::seconds($interval),
            default => CarbonInterval::fromString($interval),
        };
    }
}
