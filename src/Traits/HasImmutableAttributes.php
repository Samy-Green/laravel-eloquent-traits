<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Exceptions\ImmutableAttributeException;
use Illuminate\Database\Eloquent\Model;

/**
 * Interdit la modification de certains attributs après la création
 * (numéro de facture, montant signé, identifiant externe...).
 *
 * Propriétés optionnelles du modèle :
 * - array $immutable              Attributs verrouillés.
 * - bool  $immutableAllowsFilling Autorise à renseigner une fois un attribut resté null (défaut : true).
 *
 * Toute tentative lève ImmutableAttributeException à la sauvegarde.
 */
trait HasImmutableAttributes
{
    /**
     * Désactive temporairement le verrou pour cette classe.
     */
    protected static bool $immutabilityDisabled = false;

    public static function bootHasImmutableAttributes(): void
    {
        static::updating(function (Model $model): void {
            if (static::$immutabilityDisabled) {
                return;
            }

            $violations = array_values(array_filter(
                $model->getImmutableAttributes(),
                fn (string $attribute) => $model->isDirty($attribute)
                    && ! ($model->immutableAllowsFilling() && $model->getRawOriginal($attribute) === null),
            ));

            if ($violations !== []) {
                throw new ImmutableAttributeException($model, $violations);
            }
        });
    }

    /**
     * Exécute un traitement en levant le verrou (migrations de données, corrections d'administration).
     */
    public static function withoutImmutability(callable $callback): mixed
    {
        $previous = static::$immutabilityDisabled;
        static::$immutabilityDisabled = true;

        try {
            return $callback();
        } finally {
            static::$immutabilityDisabled = $previous;
        }
    }

    public function isImmutableAttribute(string $attribute): bool
    {
        return in_array($attribute, $this->getImmutableAttributes(), true);
    }

    /**
     * @return array<int, string>
     */
    public function getImmutableAttributes(): array
    {
        return property_exists($this, 'immutable') ? (array) $this->immutable : [];
    }

    public function immutableAllowsFilling(): bool
    {
        return property_exists($this, 'immutableAllowsFilling') ? (bool) $this->immutableAllowsFilling : true;
    }
}
