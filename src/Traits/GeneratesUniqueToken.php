<?php

namespace EloquentTraits\Traits;

use EloquentTraits\Exceptions\UniqueValueGenerationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Remplit automatiquement des colonnes avec des jetons aléatoires uniques
 * (liens de partage, codes d'invitation, clés publiques...).
 *
 * Propriété du modèle :
 * - array $uniqueTokens  ['token' => 32]
 *                        ou ['code' => ['length' => 8, 'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 'prefix' => 'INV-']]
 *
 * Par défaut (propriété absente) : une colonne 'token' de 32 caractères.
 * L'alphabet par défaut est alphanumérique ; utilisez un alphabet sans
 * caractères ambigus (0/O, 1/I) pour les codes à saisir à la main.
 */
trait GeneratesUniqueToken
{
    public static function bootGeneratesUniqueToken(): void
    {
        static::creating(function (Model $model): void {
            foreach (array_keys($model->getUniqueTokenColumns()) as $column) {
                if (blank($model->getAttribute($column))) {
                    $model->setAttribute($column, $model->generateUniqueToken($column));
                }
            }
        });
    }

    /**
     * Génère un jeton unique pour une colonne (sans l'affecter).
     */
    public function generateUniqueToken(string $column = 'token'): string
    {
        $config = $this->getUniqueTokenColumns()[$column] ?? ['length' => 32];
        $attempts = 10;

        for ($i = 0; $i < $attempts; $i++) {
            $token = ($config['prefix'] ?? '').$this->randomToken($config['length'] ?? 32, $config['alphabet'] ?? null);

            if (! $this->newQueryWithoutScopes()->where($column, $token)->exists()) {
                return $token;
            }
        }

        throw UniqueValueGenerationException::for(static::class, $column, $attempts);
    }

    /**
     * Remplace le jeton d'une colonne et sauvegarde le modèle.
     */
    public function regenerateToken(string $column = 'token'): string
    {
        $token = $this->generateUniqueToken($column);
        $this->forceFill([$column => $token])->save();

        return $token;
    }

    /**
     * Retrouve un modèle par son jeton.
     */
    public static function findByToken(string $token, string $column = 'token'): ?static
    {
        return static::query()->where($column, $token)->first();
    }

    /**
     * Tirage cryptographiquement sûr dans l'alphabet donné.
     */
    protected function randomToken(int $length, ?string $alphabet): string
    {
        if ($alphabet === null) {
            return Str::random($length);
        }

        $max = strlen($alphabet) - 1;
        $token = '';

        for ($i = 0; $i < $length; $i++) {
            $token .= $alphabet[random_int(0, $max)];
        }

        return $token;
    }

    /**
     * @return array<string, array{length?: int, alphabet?: string|null, prefix?: string}>
     */
    public function getUniqueTokenColumns(): array
    {
        $columns = property_exists($this, 'uniqueTokens') ? (array) $this->uniqueTokens : ['token' => 32];
        $normalized = [];

        foreach ($columns as $column => $config) {
            if (is_int($column)) {
                [$column, $config] = [$config, []];
            }

            $normalized[$column] = is_int($config) ? ['length' => $config] : (array) $config;
        }

        return $normalized;
    }
}
