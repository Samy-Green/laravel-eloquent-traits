<?php

use Illuminate\Support\Facades\Schema;
use Vendor\EloquentTraits\Tests\Models\CompressImageModel;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;


/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
|
| Génère une "vraie" image en mémoire et la stocke sur le disque fake
|
*/

if (! function_exists('fakeImage')) {
  function fakeImage(string $disk, string $path, int $width = 1000, int $height = 1000, string $color = 'f00')
  {
    // $manager = new ImageManager(Driver::class);
    // $image = $manager->create($width, $height)->fill($color);

    $image = Image::create($width, $height)->fill($color);
    $encoded = $image->encodeByPath($path);
    // $image->save($path, disk: $disk);
    Storage::disk($disk)->put($path, $encoded);
  }
}


/*
|--------------------------------------------------------------------------
| Setup / Teardown
|--------------------------------------------------------------------------
*/

beforeEach(function () {
  Schema::create('compress_images', function ($table) {
    $table->id();
    $table->string('image')->nullable();
    $table->string('custom_image')->nullable();
    $table->timestamps();
  });

  Storage::fake('public');
  Storage::fake('local');
});

afterEach(function () {
  Schema::dropIfExists('compress_images');
});


/*
|--------------------------------------------------------------------------
| Tests du trait CompressImage
|--------------------------------------------------------------------------
*/

it('compresses an image larger than max size', function () {
  $model = new CompressImageModel();

  fakeImage('public', 'big.jpg', 2000, 2000);

  expect(Storage::disk('public')->exists('big.jpg'))->toBeTrue();
  $model->image = 'big.jpg';
  $model->save();

  // Vérifie que sa taille est > 50 Ko
  $sizeKb = Storage::disk('public')->size($model->image) / 1024;
  expect($sizeKb)->toBeGreaterThan(50);
  $model->compressImageLogic(force: true);

  $files = Storage::disk('public')->allFiles();
  expect($files[0])->toEndWith('.webp')
    ->and(Storage::disk('public')->exists('big.jpg'))->toBeFalse();
});

it('does not compress if image is under max size', function () {
  $model = new CompressImageModel();

  fakeImage('public', 'small.jpg', 100, 100);

  $model->image = 'small.jpg';
  $model->save();

  $model->compressImageLogic(force: true);

  expect(Storage::disk('public')->exists('small.jpg'))->toBeTrue();
});

it('skips external URLs', function () {
  $model = new CompressImageModel();
  $model->image = 'https://example.com/image.jpg';
  $model->save();

  $model->compressImageLogic(force: true);

  expect($model->image)->toBe('https://example.com/image.jpg');
});

it('compresses a custom disk image', function () {
  $model = new CompressImageModel();

  fakeImage('local', 'custom.png', 5000, 5000);

  // Vérifie que sa taille est > 50 Ko
  $sizeKb = Storage::disk('local')->size('custom.png') / 1024;
  expect($sizeKb)->toBeGreaterThan(50);

  $model->custom_image = 'custom.png';
  $model->save();

  $model->compressImageLogic(force: true);

  $files = Storage::disk('local')->allFiles();
  expect($files[0])->toEndWith('.webp')
    ->and(Storage::disk('local')->exists('custom.png'))->toBeFalse();
});

it('forces compression even if field did not change', function () {
  $model = new CompressImageModel();

  fakeImage('public', 'force.jpg', 2000, 2000);

  $model->image = 'force.jpg';
  $model->save();

  $model->compressImageLogic(force: true);

  expect(Storage::disk('public')->exists('force.webp'))->toBeTrue();
});
