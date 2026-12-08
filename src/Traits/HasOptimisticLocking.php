<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Exceptions\StaleModelException;
use Illuminate\Database\Eloquent\Model;

/**
 * Verrouillage optimiste : empêche d'écraser silencieusement les
 * modifications faites par quelqu'un d'autre depuis la lecture du modèle.
 *
 * Chaque mise à jour « réserve » atomiquement la version suivante
 * (UPDATE ... WHERE version = version lue) : si personne n'a modifié la
 * ligne, la sauvegarde continue ; sinon StaleModelException est levée.
 *
 * Propriétés optionnelles du modèle :
 * - string $lockVersionColumn  Colonne entière (défaut : 'lock_version').
 *
 * Formulaires : renvoyez la version lue dans un champ caché et affectez-la
 * au modèle avant la mise à jour ; c'est elle qui sera contrôlée.
 *
 * Conseil : effectuez vos sauvegardes dans une transaction pour que la
 * réservation de version soit annulée si la sauvegarde échoue ensuite.
 */
trait HasOptimisticLocking
{
    /**
     * Désactive temporairement le contrôle pour cette classe.
     */
    protected static bool $optimisticLockingDisabled = false;

    public static function bootHasOptimisticLocking(): void
    {
        static::creating(function (Model $model): void {
            $column = $model->getLockVersionColumn();

            if ($model->getAttribute($column) === null) {
                $model->setAttribute($column, 1);
            }
        });

        static::updating(function (Model $model): void {
            if (static::$optimisticLockingDisabled) {
                return;
            }

            $column = $model->getLockVersionColumn();
            $expected = $model->getExpectedLockVersion();

            $claimed = $model->newQueryWithoutScopes()
                ->whereKey($model->getKey())
                ->where($column, $expected)
                ->update([$column => $expected + 1]);

            if ($claimed === 0) {
                throw new StaleModelException($model, $expected);
            }

            $model->setAttribute($column, $expected + 1);
        });

        static::deleting(function (Model $model): void {
            if (static::$optimisticLockingDisabled || ! $model->exists) {
                return;
            }

            $column = $model->getLockVersionColumn();
            $expected = $model->getExpectedLockVersion();
            $current = $model->newQueryWithoutScopes()->whereKey($model->getKey())->value($column);

            if ($current !== null && (int) $current !== $expected) {
                throw new StaleModelException($model, $expected);
            }
        });
    }

    /**
     * Exécute un traitement sans contrôle de version.
     */
    public static function withoutOptimisticLocking(callable $callback): mixed
    {
        $previous = static::$optimisticLockingDisabled;
        static::$optimisticLockingDisabled = true;

        try {
            return $callback();
        } finally {
            static::$optimisticLockingDisabled = $previous;
        }
    }

    /**
     * Version attendue en base : celle affectée explicitement (ex. champ caché
     * d'un formulaire), sinon celle lue au chargement du modèle.
     */
    public function getExpectedLockVersion(): int
    {
        $column = $this->getLockVersionColumn();

        return $this->isDirty($column)
            ? (int) $this->getAttribute($column)
            : (int) $this->getRawOriginal($column);
    }

    public function getLockVersion(): int
    {
        return (int) $this->getAttribute($this->getLockVersionColumn());
    }

    public function getLockVersionColumn(): string
    {
        return property_exists($this, 'lockVersionColumn') ? $this->lockVersionColumn : 'lock_version';
    }
}
