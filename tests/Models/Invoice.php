<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\GeneratesUniqueToken;
use EloquentTraits\Traits\HasImmutableAttributes;
use EloquentTraits\Traits\HasOptimisticLocking;
use EloquentTraits\Traits\HasSequentialReference;
use EloquentTraits\Traits\SanitizesAttributes;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use GeneratesUniqueToken, HasImmutableAttributes, HasOptimisticLocking, HasSequentialReference, SanitizesAttributes;

    protected $guarded = [];

    protected string $referenceFormat = 'INV-{Y}-{seq}';

    protected int $referencePadding = 4;

    protected array $referenceScopes = ['company_id'];

    protected array $uniqueTokens = [
        'token' => 40,
        'code' => ['length' => 6, 'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 'prefix' => 'C-'],
    ];

    protected array $immutable = ['reference', 'amount'];

    protected array $sanitize = [
        'email' => 'lower',
        'customer' => ['squish', 'title'],
        'phone' => 'digits',
        'notes' => 'shout',
    ];

    protected array $sanitizeExcept = ['secret'];

    /**
     * Filtre personnalisé « shout ».
     */
    protected function sanitizeShout(string $value): string
    {
        return strtoupper($value).'!';
    }
}
