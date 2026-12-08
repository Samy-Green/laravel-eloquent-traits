<?php

use EloquentTraits\Tests\Models\SlugModel;
use EloquentTraits\Tests\Models\TitleSlugModel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('slug_models', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('title')->nullable();
        $table->string('slug')->nullable();
        $table->string('custom_slug')->nullable();
        $table->unsignedInteger('team_id')->nullable();
        $table->softDeletes();
    });
});

it('generates a slug on creation', function () {
    expect(SlugModel::create(['name' => 'Hello World'])->slug)->toBe('hello-world');
});

it('does not generate a slug when the source is empty', function () {
    expect(SlugModel::create(['name' => null])->slug)->toBeNull();
});

it('increments the slug of duplicates', function () {
    SlugModel::create(['name' => 'Duplicate']);
    SlugModel::create(['name' => 'Duplicate']);

    expect(SlugModel::create(['name' => 'Duplicate'])->slug)->toBe('duplicate-3');
});

it('keeps a slug provided on creation', function () {
    expect(SlugModel::create(['name' => 'X', 'slug' => 'my-custom-slug'])->slug)->toBe('my-custom-slug');
});

it('regenerates the slug when the source changes', function () {
    $model = SlugModel::create(['name' => 'Initial Name']);
    $model->update(['name' => 'Updated Name']);

    expect($model->slug)->toBe('updated-name');
});

it('does not regenerate the slug of the model itself on update', function () {
    $model = SlugModel::create(['name' => 'Same']);
    $model->update(['name' => 'same']);

    expect($model->slug)->toBe('same');
});

it('keeps a manually modified slug on update', function () {
    $model = SlugModel::create(['name' => 'Initial Name']);
    $model->fill(['slug' => 'manual-slug', 'name' => 'Updated Name'])->save();

    expect($model->slug)->toBe('manual-slug');
});

it('regenerates the slug when it is emptied', function () {
    $model = SlugModel::create(['name' => 'Original Name']);
    $model->fill(['slug' => null, 'name' => 'Updated Name'])->save();

    expect($model->slug)->toBe('updated-name');
});

it('can disable regeneration on update', function () {
    $model = new class extends SlugModel
    {
        protected bool $slugRegenerateOnUpdate = false;
    };
    $model->fill(['name' => 'First'])->save();
    $model->update(['name' => 'Second']);

    expect($model->slug)->toBe('first');
});

it('supports properties redeclared directly in the model (0.x fatal error)', function () {
    $model = TitleSlugModel::create(['title' => 'Custom Column', 'team_id' => 1]);

    expect($model->custom_slug)->toBe('custom-colum')
        ->and($model->slug)->toBeNull();
});

it('respects the max length when suffixing', function () {
    TitleSlugModel::create(['title' => 'Very long title here', 'team_id' => 1]);
    $second = TitleSlugModel::create(['title' => 'Very long title here', 'team_id' => 1]);

    expect($second->custom_slug)->toBe('very-long-2')
        ->and(strlen($second->custom_slug))->toBeLessThanOrEqual(12);
});

it('scopes uniqueness to the given columns', function () {
    TitleSlugModel::create(['title' => 'Test', 'team_id' => 1]);

    expect(TitleSlugModel::create(['title' => 'Test', 'team_id' => 2])->custom_slug)->toBe('test')
        ->and(TitleSlugModel::create(['title' => 'Test', 'team_id' => 1])->custom_slug)->toBe('test-2');
});

it('takes soft deleted rows into account', function () {
    TitleSlugModel::create(['title' => 'Trashed', 'team_id' => 1])->delete();

    expect(TitleSlugModel::create(['title' => 'Trashed', 'team_id' => 1])->custom_slug)->toBe('trashed-2');
});

it('builds the slug from several source fields', function () {
    $model = new class extends SlugModel
    {
        protected array $slugSourceField = ['title', 'name'];
    };
    $model->fill(['title' => 'Senior', 'name' => 'Developer'])->save();

    expect($model->slug)->toBe('senior-developer');
});

it('falls back to a random slug for non transliterable values', function () {
    expect(SlugModel::create(['name' => '🙂🙂'])->slug)->toMatch('/^[a-z0-9]{8}$/');
});

it('does not confuse similar prefixes', function () {
    SlugModel::create(['name' => 'Post']);
    SlugModel::create(['name' => 'Post office']);

    expect(SlugModel::create(['name' => 'Post'])->slug)->toBe('post-2');
});

it('finds a model by its slug', function () {
    $model = SlugModel::create(['name' => 'Find me']);

    expect(SlugModel::findBySlug('find-me')?->is($model))->toBeTrue()
        ->and(SlugModel::whereSlug('find-me')->count())->toBe(1)
        ->and(SlugModel::findBySlug('missing'))->toBeNull();

    SlugModel::findBySlugOrFail('missing');
})->throws(ModelNotFoundException::class);
