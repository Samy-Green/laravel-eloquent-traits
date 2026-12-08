<?php

use EloquentTraits\Tests\Models\UuidModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function () {
    Schema::create('uuid_models', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('name')->nullable();
    });
});

it('generates a uuid on instantiation', function () {
    expect(Str::isUuid((new UuidModel(['name' => 'Draft']))->id))->toBeTrue();
});

it('generates a uuid on creation', function () {
    $model = UuidModel::create(['name' => 'Test']);

    expect(Str::isUuid($model->id))->toBeTrue()
        ->and(UuidModel::find($model->id))->not->toBeNull();
});

it('does not override an existing uuid', function () {
    $uuid = '123e4567-e89b-12d3-a456-426614174000';

    expect(UuidModel::create(['id' => $uuid, 'name' => 'Custom'])->id)->toBe($uuid);
});

it('keeps the database uuid when hydrating', function () {
    $model = UuidModel::create(['name' => 'Stored']);

    expect(UuidModel::first()->id)->toBe($model->id);
});

it('is not incrementing and uses a string key', function () {
    $model = new UuidModel;

    expect($model->getIncrementing())->toBeFalse()
        ->and($model->getKeyType())->toBe('string');
});

it('can generate ordered uuids lazily', function () {
    $model = new class extends UuidModel
    {
        protected string $uuidVersion = 'ordered';

        protected bool $generateUuidOnInstantiation = false;
    };

    expect($model->id)->toBeNull();

    $model->fill(['name' => 'Ordered'])->save();

    expect(Str::isUuid($model->id))->toBeTrue();
});
