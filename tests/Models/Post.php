<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\CascadesSoftDeletes;
use EloquentTraits\Traits\HasActiveState;
use EloquentTraits\Traits\HasExpiration;
use EloquentTraits\Traits\HasPublication;
use EloquentTraits\Traits\Searchable;
use EloquentTraits\Traits\TracksUserstamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use CascadesSoftDeletes, HasActiveState, HasExpiration, HasPublication, Searchable, SoftDeletes, TracksUserstamps;

    protected $guarded = [];

    protected array $searchable = ['title', 'body', 'author.name'];

    protected array $cascadeDeletes = ['comments', 'logs'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PostLog::class);
    }
}
