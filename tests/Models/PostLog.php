<?php

namespace EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Enfant sans SoftDeletes : conservé lors d'un soft delete du parent.
 */
class PostLog extends Model
{
    protected $guarded = [];
}
