<?php

use EloquentTraits\Exceptions\ImmutableAttributeException;
use EloquentTraits\Tests\Models\Invoice;

beforeEach(fn () => createSharedTables());

it('prevents changing immutable attributes', function () {
    $invoice = Invoice::create(['amount' => 100]);

    $invoice->update(['amount' => 200]);
})->throws(ImmutableAttributeException::class);

it('allows changing other attributes', function () {
    $invoice = Invoice::create(['amount' => 100]);
    $invoice->update(['status' => 'paid']);

    expect($invoice->fresh()->status)->toBe('paid');
});

it('allows filling an attribute that was null', function () {
    $invoice = Invoice::create();
    $invoice->update(['amount' => 50]);

    expect($invoice->fresh()->amount)->toBe(50);
});

it('can be bypassed explicitly', function () {
    $invoice = Invoice::create(['amount' => 100]);

    Invoice::withoutImmutability(fn () => $invoice->update(['amount' => 120]));

    expect($invoice->fresh()->amount)->toBe(120)
        ->and($invoice->isImmutableAttribute('amount'))->toBeTrue();
});
