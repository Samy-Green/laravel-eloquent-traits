<?php

use EloquentTraits\Tests\Models\Invoice;
use Illuminate\Support\Carbon;

beforeEach(fn () => createSharedTables());

afterEach(fn () => Carbon::setTestNow());

it('generates sequential references', function () {
    Carbon::setTestNow('2026-03-10');

    expect(Invoice::create(['company_id' => 1])->reference)->toBe('INV-2026-0001')
        ->and(Invoice::create(['company_id' => 1])->reference)->toBe('INV-2026-0002');
});

it('restarts the sequence each period', function () {
    Carbon::setTestNow('2025-12-31');
    Invoice::create(['company_id' => 1]);
    Invoice::create(['company_id' => 1]);

    Carbon::setTestNow('2026-01-01');

    expect(Invoice::create(['company_id' => 1])->reference)->toBe('INV-2026-0001');
});

it('keeps one sequence per scope', function () {
    Carbon::setTestNow('2026-03-10');
    Invoice::create(['company_id' => 1]);

    expect(Invoice::create(['company_id' => 2])->reference)->toBe('INV-2026-0001');
});

it('keeps counting beyond the padding', function () {
    Carbon::setTestNow('2026-03-10');
    Invoice::create(['company_id' => 1, 'reference' => 'INV-2026-9999']);

    expect(Invoice::create(['company_id' => 1])->reference)->toBe('INV-2026-10000')
        ->and(Invoice::create(['company_id' => 1])->reference)->toBe('INV-2026-10001');
});

it('keeps a provided reference and finds by reference', function () {
    $invoice = Invoice::create(['reference' => 'MANUAL-1']);

    expect(Invoice::findByReference('MANUAL-1')?->is($invoice))->toBeTrue();
});

it('requires a format ending with {seq}', function () {
    $invoice = new class extends Invoice
    {
        protected string $referenceFormat = '{seq}-{Y}';
    };

    $invoice->nextReference();
})->throws(InvalidArgumentException::class);
