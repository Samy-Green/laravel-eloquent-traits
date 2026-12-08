<?php

namespace EloquentTraits\Support;

use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

/**
 * Utilitaires partagés par les traits manipulant des images.
 *
 * @internal
 */
final class Images
{
    /**
     * Résout le gestionnaire d'images : celui de l'application si
     * intervention/image-laravel est installé, sinon un gestionnaire
     * construit avec le driver configuré.
     */
    public static function manager(): ImageManager
    {
        if (function_exists('app') && app()->bound('image')) {
            $manager = app('image');

            if ($manager instanceof ImageManager) {
                return $manager;
            }
        }

        return match (strtolower((string) config('eloquent-traits.images.driver', 'gd'))) {
            'imagick' => ImageManager::imagick(),
            default => ImageManager::gd(),
        };
    }

    /**
     * Indique si une valeur est une URL distante (http/https).
     */
    public static function isRemote(?string $path): bool
    {
        return $path !== null && Str::startsWith($path, ['http://', 'https://']);
    }
}
