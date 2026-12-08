<?php

use EloquentTraits\Tests\Models\MediaModel;
use EloquentTraits\Tests\Models\ThumbnailModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::create('thumbnail_models', function (Blueprint $table) {
        $table->id();
        $table->string('photo_path')->nullable();
        $table->string('thumbnail')->nullable();
        $table->string('avatar')->nullable();
        $table->string('avatar_thumb')->nullable();
        $table->string('other')->nullable();
        $table->timestamps();
    });

    Storage::fake('public');
    Storage::fake('local');
});

it('generates a thumbnail automatically on save', function () {
    fakeImage('public', 'photos/my-photo.jpg');

    $model = ThumbnailModel::create(['photo_path' => 'photos/my-photo.jpg']);

    expect($model->thumbnail)->toBe("thumbnails/my-photo_{$model->id}_thumb.webp")
        ->and($model->fresh()->thumbnail)->toBe($model->thumbnail);
    Storage::disk('public')->assertExists($model->thumbnail);

    $size = getimagesizefromstring(Storage::disk('public')->get($model->thumbnail));
    expect([$size[0], $size[1]])->toBe([200, 150]);
});

it('handles several configurations at once', function () {
    fakeImage('public', 'photo.jpg');
    fakeImage('local', 'avatar.png', 100, 100);

    $model = ThumbnailModel::create(['photo_path' => 'photo.jpg', 'avatar' => 'avatar.png']);

    Storage::disk('public')->assertExists($model->thumbnail);
    Storage::disk('local')->assertExists($model->avatar_thumb);
    expect($model->avatar_thumb)->toStartWith('avatars/thumbs/');
});

it('generates a thumbnail from a remote url', function () {
    Http::fake(['https://example.com/*' => Http::response(fakeImageContent(300, 300), 200)]);

    $model = ThumbnailModel::create(['photo_path' => 'https://example.com/external-image.jpg?v=2']);

    expect($model->thumbnail)->toStartWith('thumbnails/external-image_');
    Storage::disk('public')->assertExists($model->thumbnail);
});

it('does not regenerate when the source did not change', function () {
    fakeImage('public', 'photo.jpg');
    $model = ThumbnailModel::create(['photo_path' => 'photo.jpg']);
    Storage::disk('public')->delete($model->thumbnail);

    $model->update(['other' => 'changed']);
    $model->save();

    Storage::disk('public')->assertMissing($model->thumbnail);
});

it('replaces the previous thumbnail when the source changes', function () {
    fakeImage('public', 'first.jpg');
    fakeImage('public', 'second.jpg');
    $model = ThumbnailModel::create(['photo_path' => 'first.jpg']);
    $first = $model->thumbnail;

    $model->update(['photo_path' => 'second.jpg']);

    expect($model->thumbnail)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($model->thumbnail);
});

it('clears the thumbnail when the source is removed', function () {
    fakeImage('public', 'photo.jpg');
    $model = ThumbnailModel::create(['photo_path' => 'photo.jpg']);
    $thumb = $model->thumbnail;

    $model->update(['photo_path' => null]);

    expect($model->fresh()->thumbnail)->toBeNull();
    Storage::disk('public')->assertMissing($thumb);
});

it('can force the generation manually', function () {
    $model = new class extends ThumbnailModel
    {
        protected bool $generateThumbnailsAutomatically = false;
    };
    fakeImage('public', 'photo.jpg');
    $model->fill(['photo_path' => 'photo.jpg'])->save();
    expect($model->thumbnail)->toBeNull();

    $model->refresh()->generateThumbnail(force: true);

    Storage::disk('public')->assertExists($model->thumbnail);
});

it('works together with CompressImage on the same field', function () {
    fakeImage('public', 'combo.jpg', 600, 600);

    $model = MediaModel::create(['photo_path' => 'combo.jpg']);

    expect($model->photo_path)->toBe('combo.webp')
        ->and($model->thumbnail)->toStartWith('thumbnails/combo_');
    Storage::disk('public')->assertExists($model->thumbnail);
});

it('logs instead of failing on invalid images', function () {
    Storage::disk('public')->put('broken.jpg', 'not an image');

    $model = ThumbnailModel::create(['photo_path' => 'broken.jpg']);

    expect($model->thumbnail)->toBeNull();
});
