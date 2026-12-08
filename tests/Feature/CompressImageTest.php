<?php

use EloquentTraits\Tests\Models\CompressImageModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::create('compress_images', function (Blueprint $table) {
        $table->id();
        $table->string('image')->nullable();
        $table->string('custom_image')->nullable();
        $table->string('other')->nullable();
        $table->timestamps();
    });

    Storage::fake('public');
    Storage::fake('local');
});

it('compresses a heavy image automatically on save', function () {
    fakeImage('public', 'photos/big.jpg', 600, 600);
    expect(Storage::disk('public')->size('photos/big.jpg') / 1024)->toBeGreaterThan(50);

    $model = CompressImageModel::create(['image' => 'photos/big.jpg']);

    expect($model->image)->toBe('photos/big.webp')
        ->and($model->fresh()->image)->toBe('photos/big.webp');
    Storage::disk('public')->assertMissing('photos/big.jpg');
    Storage::disk('public')->assertExists('photos/big.webp');
});

it('compresses on update when the field changes', function () {
    $model = CompressImageModel::create();
    fakeImage('local', 'custom.png', 600, 600);

    $model->update(['custom_image' => 'custom.png']);

    expect($model->fresh()->custom_image)->toBe('custom.webp');
    Storage::disk('local')->assertMissing('custom.png');
});

it('does not compress images under the max size', function () {
    fakeImage('public', 'small.jpg', 50, 50);

    $model = CompressImageModel::create(['image' => 'small.jpg']);

    expect($model->image)->toBe('small.jpg');
    Storage::disk('public')->assertExists('small.jpg');
});

it('skips remote urls', function () {
    $model = CompressImageModel::create(['image' => 'https://example.com/image.jpg']);

    expect($model->image)->toBe('https://example.com/image.jpg');
});

it('does not touch images when another field changes', function () {
    $model = new class extends CompressImageModel
    {
        public bool $compressImagesAutomatically = false;
    };
    fakeImage('public', 'keep.jpg', 600, 600);
    $model->fill(['image' => 'keep.jpg'])->save();

    $model->compressImagesAutomatically = true;
    $model->update(['other' => 'x']);

    Storage::disk('public')->assertExists('keep.jpg');
});

it('can force the compression manually', function () {
    $model = new class extends CompressImageModel
    {
        protected bool $compressImagesAutomatically = false;
    };
    fakeImage('public', 'force.jpg', 600, 600);
    $model->fill(['image' => 'force.jpg'])->save();
    $model->refresh();

    $model->compressImageLogic(force: true);

    expect($model->image)->toBe('force.webp');
    Storage::disk('public')->assertExists('force.webp');
});

it('never overwrites an existing webp file', function () {
    Storage::disk('public')->put('photo.webp', 'another file');
    fakeImage('public', 'photo.jpg', 600, 600);

    $model = CompressImageModel::create(['image' => 'photo.jpg']);

    expect($model->image)->not->toBe('photo.webp')->toEndWith('.webp')
        ->and(Storage::disk('public')->get('photo.webp'))->toBe('another file');
});

it('resizes images wider than the max width', function () {
    $model = new class extends CompressImageModel
    {
        protected int $imageCompressionMaxWidth = 100;
    };
    fakeImage('public', 'wide.jpg', 800, 400);

    $model->fill(['image' => 'wide.jpg'])->save();

    $size = getimagesizefromstring(Storage::disk('public')->get($model->image));
    expect($size[0])->toBe(100)->and($size[1])->toBe(50);
});
