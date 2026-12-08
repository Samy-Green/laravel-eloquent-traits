<?php

use EloquentTraits\Tests\Models\Post;

beforeEach(fn () => createSharedTables());

it('provides scopes and helpers', function () {
    $active = Post::create(['title' => 'A'])->fresh(); // valeur par défaut issue de la base
    $inactive = Post::create(['title' => 'B', 'is_active' => false]);

    expect(Post::active()->pluck('id')->all())->toBe([$active->id])
        ->and(Post::inactive()->pluck('id')->all())->toBe([$inactive->id])
        ->and($active->isActive())->toBeTrue()
        ->and($inactive->fresh()->isActive())->toBeFalse();

    $inactive->activate();
    $active->toggleActive();

    expect($inactive->fresh()->isActive())->toBeTrue()
        ->and($active->fresh()->isInactive())->toBeTrue();
});

it('can hide inactive models by default', function () {
    $model = new class extends Post
    {
        protected $table = 'posts';

        protected bool $hideInactiveByDefault = true;
    };

    $model::create(['title' => 'Visible']);
    $model::create(['title' => 'Hidden', 'is_active' => false]);

    expect($model::count())->toBe(1)
        ->and($model::withInactive()->count())->toBe(2)
        ->and($model::onlyInactive()->pluck('title')->all())->toBe(['Hidden'])
        ->and($model::inactive()->count())->toBe(1);
});
