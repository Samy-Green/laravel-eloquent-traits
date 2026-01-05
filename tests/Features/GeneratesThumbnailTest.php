<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Vendor\EloquentTraits\Tests\Models\ThumbnailModel;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Laravel\Facades\Image;

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('fakeImageContent')) {

  function fakeImageContent(int $width = 1000, int $height = 1000, string $color = 'fff')
  {
    $image = Image::create($width, $height)->fill($color);
    $encoded = $image->toJpeg();
    return (string) $encoded;
    // Storage::disk($disk)->put($path, $encoded);
  }
}

/*
|--------------------------------------------------------------------------
| Setup
|--------------------------------------------------------------------------
*/

beforeEach(function () {
  Schema::create('thumbnail_models', function ($table) {
    $table->id();
    $table->string('image')->nullable();
    $table->string('photo_path')->nullable();
    $table->string('thumbnail')->nullable();
    $table->string('avatar')->nullable();
    $table->string('avatar_thumb')->nullable();
    $table->timestamps();
  });

  Storage::fake('public');
  Storage::fake('local');
});

/*
|--------------------------------------------------------------------------
| Tests
|--------------------------------------------------------------------------
*/

it('generates a thumbnail when a local image is saved', function () {
  $content = fakeImageContent(1000, 1000);
  Storage::disk('public')->put('photos/my-photo.jpg', $content);

  expect(Storage::disk('public')->exists('photos/my-photo.jpg'))->toBeTrue();

  $model = ThumbnailModel::create([
    'photo_path' => 'photos/my-photo.jpg'
  ]);

  $model->generateThumbnail(true);

  // Vérifie que le champ thumbnail a été rempli
  expect($model->thumbnail)->not->toBeNull()
    ->and($model->thumbnail)->toStartWith('thumbnails/my-photo_')
    ->and($model->thumbnail)->toEndWith('_thumb.webp');

  // Vérifie que le fichier existe réellement sur le disque
  expect(Storage::disk('public')->exists($model->thumbnail))->toBeTrue();
});

it('handles multiple thumbnail configurations simultaneously', function () {
  Storage::disk('public')->put('photo.jpg', fakeImageContent());
  Storage::disk('local')->put('avatar.png', fakeImageContent());

  $model = ThumbnailModel::create([
    'photo_path' => 'photo.jpg',
    'avatar'     => 'avatar.png'
  ]);

  $model->generateThumbnail(true);

  expect(Storage::disk('public')->exists($model->thumbnail))->toBeTrue()
    ->and(Storage::disk('local')->exists($model->avatar_thumb))->toBeTrue()
    ->and($model->avatar_thumb)->toStartWith('avatars/thumbs/');
});

it('can generate thumbnail from an external URL', function () {
  $externalUrl = 'https://example.com/external-image.jpg';

  // Mock de l'appel HTTP
  Http::fake([
    $externalUrl => Http::response(fakeImageContent(), 200)
  ]);

  $model = ThumbnailModel::create([
    'photo_path' => $externalUrl
  ]);

  $model->generateThumbnail(true);

  expect($model->thumbnail)->not->toBeNull();
  // Par défaut, le disk est public dans la config du modèle
  expect(Storage::disk('public')->exists($model->thumbnail))->toBeTrue();
});

it('does not regenerate thumbnail if source field has not changed', function () {
  Storage::disk('public')->put('photo.jpg', fakeImageContent());

  $model = ThumbnailModel::create(['photo_path' => 'photo.jpg']);
  $firstThumb = $model->thumbnail;

  $model->generateThumbnail();

  // Mise à jour d'un autre champ
  $model->update(['updated_at' => now()]);

  expect($model->thumbnail)->toBe($firstThumb);
});
