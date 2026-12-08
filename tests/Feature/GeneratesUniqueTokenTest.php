<?php

use EloquentTraits\Tests\Models\Invoice;

beforeEach(fn () => createSharedTables());

it('fills token columns on creation', function () {
    $invoice = Invoice::create();

    expect($invoice->token)->toHaveLength(40)
        ->and($invoice->code)->toMatch('/^C-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/');
});

it('keeps provided tokens', function () {
    expect(Invoice::create(['token' => 'given'])->token)->toBe('given');
});

it('generates distinct tokens', function () {
    $tokens = collect(range(1, 20))->map(fn () => Invoice::create()->token);

    expect($tokens->unique())->toHaveCount(20);
});

it('regenerates a token and finds models by token', function () {
    $invoice = Invoice::create();
    $old = $invoice->token;

    $new = $invoice->regenerateToken();

    expect($new)->not->toBe($old)
        ->and(Invoice::findByToken($new)?->is($invoice))->toBeTrue()
        ->and(Invoice::findByToken($old))->toBeNull();
});
