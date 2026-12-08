<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\CascadesSoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use CascadesSoftDeletes, SoftDeletes;

    protected $guarded = [];

    protected array $cascadeDeletes = ['replies'];

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }
}
