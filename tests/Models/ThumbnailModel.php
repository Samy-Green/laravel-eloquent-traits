<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\GeneratesThumbnail;
use Illuminate\Database\Eloquent\Model;

class ThumbnailModel extends Model
{
    use GeneratesThumbnail;

    protected $table = 'thumbnail_models';

    protected $guarded = [];

    protected array $thumbnailConfig = [
        [
            'source' => 'photo_path',
            'target' => 'thumbnail',
            'width' => 200,
            'height' => 150,
            'disk' => 'public',
            'prefix' => 'thumbnails/',
        ],
        [
            'source' => 'avatar',
            'target' => 'avatar_thumb',
            'width' => 50,
            'height' => 50,
            'fit' => 'contain',
            'disk' => 'local',
            'prefix' => 'avatars/thumbs/',
        ],
    ];
}
