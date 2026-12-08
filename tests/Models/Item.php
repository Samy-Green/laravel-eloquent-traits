<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\HasPosition;
use EloquentTraits\Traits\HasSingleDefault;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasPosition, HasSingleDefault;

    protected $guarded = [];

    public $timestamps = false;

    protected array $positionGroups = ['list_id'];

    protected array $defaultFlagGroups = ['list_id'];
}
