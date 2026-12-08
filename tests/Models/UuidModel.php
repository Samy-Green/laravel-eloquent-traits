<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\UseUuid;
use Illuminate\Database\Eloquent\Model;

class UuidModel extends Model
{
    use UseUuid;

    protected $table = 'uuid_models';

    protected $fillable = ['id', 'name'];

    public $timestamps = false;
}
