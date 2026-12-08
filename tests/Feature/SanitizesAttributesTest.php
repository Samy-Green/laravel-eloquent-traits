<?php

use EloquentTraits\Tests\Models\Invoice;

beforeEach(fn () => createSharedTables());

it('trims strings and converts empty strings to null', function () {
    $invoice = Invoice::create(['status' => '  paid  ', 'code' => 'X', 'customer' => '   ']);

    expect($invoice->status)->toBe('paid')
        ->and($invoice->customer)->toBeNull();
});

it('applies per field filters', function () {
    $invoice = Invoice::create([
        'email' => '  John.DOE@Example.COM ',
        'customer' => "  jean   \n dupont ",
        'phone' => '+33 (0)6 12-34-56-78',
    ]);

    expect($invoice->email)->toBe('john.doe@example.com')
        ->and($invoice->customer)->toBe('Jean Dupont')
        ->and($invoice->phone)->toBe('330612345678');
});

it('supports custom filters', function () {
    expect(Invoice::create(['notes' => ' hello '])->notes)->toBe('HELLO!');
});

it('never touches excluded fields', function () {
    expect(Invoice::create(['secret' => '  spaced  '])->secret)->toBe('  spaced  ');
});

it('also sanitizes on update', function () {
    $invoice = Invoice::create(['email' => 'a@b.c']);
    $invoice->update(['email' => ' NEW@B.C ']);

    expect($invoice->fresh()->email)->toBe('new@b.c');
});

it('rejects unknown filters', function () {
    (new Invoice)->applySanitizers('x', ['unknown']);
})->throws(InvalidArgumentException::class);
