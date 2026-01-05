<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Vendor\EloquentTraits\Tests\Models\SlugModel;

/*
|--------------------------------------------------------------------------
| Setup / Teardown
|--------------------------------------------------------------------------
*/

beforeEach(function () {
  Schema::create('slug_models', function (Blueprint $table) {
    $table->id();
    $table->string('name')->nullable();
    $table->string('slug')->nullable();
    $table->string('custom_slug')->nullable();
  });
});

afterEach(function () {
  Schema::dropIfExists('slug_models');
});

/*
|--------------------------------------------------------------------------
| Tests de génération de slug
|--------------------------------------------------------------------------
*/

it('generates a slug on model creation', function () {
  $model = SlugModel::create(['name' => 'Hello World']);
  expect($model->slug)->toBe('hello-world');
});

it('does not generate a slug if source field is empty', function () {
  $model = SlugModel::create(['name' => null]);
  expect($model->slug)->toBeNull();
});

it('generates a unique slug when a duplicate exists', function () {
  SlugModel::create(['name' => 'Test Slug']);
  $second = SlugModel::create(['name' => 'Test Slug']);
  expect($second->slug)->toBe('test-slug-2');
});

it('generates incremented slugs for multiple duplicates', function () {
  SlugModel::create(['name' => 'Duplicate']);
  SlugModel::create(['name' => 'Duplicate']);
  $third = SlugModel::create(['name' => 'Duplicate']);
  expect($third->slug)->toBe('duplicate-3');
});

it('does not override an existing slug on creation', function () {
  $model = SlugModel::create([
    'name' => 'Custom Slug',
    'slug' => 'my-custom-slug',
  ]);
  expect($model->slug)->toBe('my-custom-slug');
});

it('regenerates slug on update if source changed and slug not manually set', function () {
  $model = SlugModel::create(['name' => 'Initial Name']);
  $model->update(['name' => 'Updated Name']);
  expect($model->slug)->toBe('updated-name');
});

it('does not override slug if manually modified during update', function () {
  $model = SlugModel::create(['name' => 'Initial Name']);
  $model->slug = 'manual-slug';
  $model->name = 'Updated Name';
  $model->save();
  expect($model->slug)->toBe('manual-slug');
});

it('regenerates slug if slug column is emptied before update', function () {
  $model = SlugModel::create(['name' => 'Original Name']);
  $model->slug = null;
  $model->name = 'Updated Name';
  $model->save();
  expect($model->slug)->toBe('updated-name');
});

it('respects a custom slug column when overridden', function () {
  $model = new class extends SlugModel {
    protected string $slugSourceField = 'name';
    protected string $slugColumn = 'custom_slug';
  };
  $model->name = 'Custom Column';
  $model->save();

  expect($model->custom_slug)->toBe('custom-column')
    ->and($model->slug)->toBeNull();
});

it('generates incremented slug for duplicates in custom column', function () {
  $first = new class extends SlugModel {
    protected string $slugSourceField = 'name';
    protected string $slugColumn = 'custom_slug';
  };
  $first->name = 'Test';
  $first->save();

  $second = new class extends SlugModel {
    protected string $slugSourceField = 'name';
    protected string $slugColumn = 'custom_slug';
  };
  $second->name = 'Test';
  $second->save();

  expect($second->custom_slug)->toBe('test-2');
});
