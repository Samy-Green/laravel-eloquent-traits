<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\GeneratesSlug;
use Illuminate\Database\Eloquent\Model;

class SlugModel extends Model
{
    use GeneratesSlug;

    protected $table = 'slug_models';

    protected $guarded = [];

    public $timestamps = false;
}
