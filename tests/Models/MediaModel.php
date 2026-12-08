<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\CompressImage;
use EloquentTraits\Traits\GeneratesThumbnail;
use Illuminate\Database\Eloquent\Model;

/**
 * Combine compression et miniature sur le même champ.
 */
class MediaModel extends Model
{
    use CompressImage, GeneratesThumbnail;

    protected $table = 'thumbnail_models';

    protected $guarded = [];

    protected array $compressibleImageFields = ['photo_path'];

    protected int $imageCompressionMaxSize = 50;

    protected array $thumbnailConfig = [
        ['source' => 'photo_path', 'target' => 'thumbnail', 'width' => 80, 'height' => 80],
    ];
}
