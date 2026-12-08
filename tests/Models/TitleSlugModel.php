<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\GeneratesSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Redéfinit directement les propriétés du trait (cas qui provoquait une
 * erreur fatale de composition en 0.x).
 */
class TitleSlugModel extends Model
{
    use GeneratesSlug, SoftDeletes;

    protected $table = 'slug_models';

    protected $guarded = [];

    public $timestamps = false;

    protected string $slugSourceField = 'title';

    protected string $slugColumn = 'custom_slug';

    protected array $slugUniqueScopes = ['team_id'];

    protected int $slugMaxLength = 12;
}
