<?php

use EloquentTraits\Tests\Models\Item;

beforeEach(fn () => createSharedTables());

function positions(int $list = 1): array
{
    return Item::where('list_id', $list)->ordered()->pluck('name')->all();
}

function makeItems(int $list = 1, array $names = ['a', 'b', 'c', 'd']): array
{
    return array_map(fn ($name) => Item::create(['list_id' => $list, 'name' => $name]), $names);
}

it('appends new items at the end of their group', function () {
    [$a, $b] = makeItems(1, ['a', 'b']);
    $other = Item::create(['list_id' => 2, 'name' => 'x']);

    expect([$a->position, $b->position, $other->position])->toBe([1, 2, 1]);
});

it('moves items up, down and to any position', function () {
    [$a, $b, $c, $d] = makeItems();

    $d->moveTo(2);
    expect(positions())->toBe(['a', 'd', 'b', 'c']);

    $d->moveDown();
    expect(positions())->toBe(['a', 'b', 'd', 'c']);

    $a->refresh()->moveToEnd();
    expect(positions())->toBe(['b', 'd', 'c', 'a'])
        ->and($a->isLast())->toBeTrue();

    $a->moveToStart();
    expect(positions())->toBe(['a', 'b', 'd', 'c']);

    $a->moveTo(99);
    expect($a->position)->toBe(4);
});

it('swaps two items', function () {
    [$a, , $c] = makeItems(1, ['a', 'b', 'c']);

    $a->swapPositionWith($c);

    expect(positions())->toBe(['c', 'b', 'a']);
});

it('closes the gap on deletion', function () {
    [, $b] = makeItems(1, ['a', 'b', 'c']);

    $b->delete();

    expect(Item::ordered()->pluck('position')->all())->toBe([1, 2]);
});

it('moves to the end of the new group when the group changes', function () {
    [$a] = makeItems(1, ['a', 'b', 'c']);
    makeItems(2, ['x']);

    $a->update(['list_id' => 2]);

    expect(positions(2))->toBe(['x', 'a'])
        ->and(Item::where('list_id', 1)->ordered()->pluck('position')->all())->toBe([1, 2]);
});

it('sets a whole new order', function () {
    [$a, $b, $c] = makeItems(1, ['a', 'b', 'c']);

    Item::setNewOrder([$c->id, $a->id, $b->id]);

    expect(positions())->toBe(['c', 'a', 'b']);
});
