<?php

use EloquentTraits\Tests\Models\Item;

beforeEach(fn () => createSharedTables());

it('makes the first item of a group the default', function () {
    $first = Item::create(['list_id' => 1]);
    $second = Item::create(['list_id' => 1]);

    expect($first->isDefault())->toBeTrue()
        ->and($second->isDefault())->toBeFalse();
});

it('keeps a single default per group', function () {
    $first = Item::create(['list_id' => 1]);
    $second = Item::create(['list_id' => 1]);
    $other = Item::create(['list_id' => 2]);

    $second->makeDefault();

    expect($first->fresh()->isDefault())->toBeFalse()
        ->and($second->fresh()->isDefault())->toBeTrue()
        ->and($other->fresh()->isDefault())->toBeTrue()
        ->and(Item::onlyDefault()->count())->toBe(2)
        ->and(Item::defaultFor(['list_id' => 1])?->is($second))->toBeTrue();
});

it('creates a new default directly', function () {
    $first = Item::create(['list_id' => 1]);
    $second = Item::create(['list_id' => 1, 'is_default' => true]);

    expect($first->fresh()->isDefault())->toBeFalse()
        ->and($second->isDefault())->toBeTrue();
});

it('promotes another item when the default is deleted', function () {
    $first = Item::create(['list_id' => 1]);
    $second = Item::create(['list_id' => 1]);

    $first->delete();

    expect($second->fresh()->isDefault())->toBeTrue();
});
