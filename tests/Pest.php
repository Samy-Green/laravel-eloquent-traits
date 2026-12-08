<?php

use EloquentTraits\Tests\TestCase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;

uses(TestCase::class)->in(__DIR__);

/*
|--------------------------------------------------------------------------
| Fonctions utilitaires des tests
|--------------------------------------------------------------------------
*/

/**
 * Contenu binaire d'une image bruitée (donc peu compressible) au format voulu.
 */
function fakeImageContent(int $width = 1000, int $height = 1000, string $format = 'jpg'): string
{
    $gd = imagecreatetruecolor($width, $height);
    mt_srand(42);

    for ($x = 0; $x < $width; $x += 2) {
        for ($y = 0; $y < $height; $y += 2) {
            imagefilledrectangle($gd, $x, $y, $x + 1, $y + 1, mt_rand(0, 0xFFFFFF));
        }
    }

    $image = ImageManager::gd()->read($gd);

    return (string) match ($format) {
        'png' => $image->toPng(),
        'webp' => $image->toWebp(100),
        default => $image->toJpeg(100),
    };
}

/**
 * Stocke une image factice sur un disque.
 */
function fakeImage(string $disk, string $path, int $width = 1000, int $height = 1000): void
{
    Storage::disk($disk)->put($path, fakeImageContent($width, $height, pathinfo($path, PATHINFO_EXTENSION)));
}

require_once __DIR__.'/Support/schema.php';
