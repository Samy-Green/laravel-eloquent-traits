<?php

use EloquentTraits\Exceptions\StaleModelException;
use EloquentTraits\Tests\Models\Invoice;

beforeEach(fn () => createSharedTables());

it('starts at version 1 and increments on each update', function () {
    $invoice = Invoice::create();
    expect($invoice->getLockVersion())->toBe(1);

    $invoice->update(['status' => 'sent']);
    $invoice->update(['status' => 'paid']);

    expect($invoice->getLockVersion())->toBe(3)
        ->and($invoice->fresh()->getLockVersion())->toBe(3);
});

it('rejects stale updates', function () {
    $invoice = Invoice::create();
    $first = Invoice::find($invoice->id);
    $second = Invoice::find($invoice->id);

    $first->update(['status' => 'first']);

    expect(fn () => $second->update(['status' => 'second']))->toThrow(StaleModelException::class)
        ->and($invoice->fresh()->status)->toBe('first');
});

it('rejects stale deletions', function () {
    $invoice = Invoice::create();
    $stale = Invoice::find($invoice->id);
    $invoice->update(['status' => 'changed']);

    $stale->delete();
})->throws(StaleModelException::class);

it('can be bypassed explicitly', function () {
    $invoice = Invoice::create();
    $stale = Invoice::find($invoice->id);
    $invoice->update(['status' => 'first']);

    Invoice::withoutOptimisticLocking(fn () => $stale->update(['status' => 'forced']));

    expect($invoice->fresh()->status)->toBe('forced');
});

it('checks the version submitted by a form', function () {
    $invoice = Invoice::create();
    $formVersion = $invoice->getLockVersion();

    // Quelqu'un d'autre modifie la facture pendant que le formulaire est ouvert.
    Invoice::find($invoice->id)->update(['status' => 'other']);

    $fresh = Invoice::find($invoice->id);
    $fresh->fill(['lock_version' => $formVersion, 'status' => 'mine']);

    expect(fn () => $fresh->save())->toThrow(StaleModelException::class);
});
