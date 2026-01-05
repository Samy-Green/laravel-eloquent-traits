<?php

namespace Vendor\EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Vendor\EloquentTraits\Traits\GeneratesThumbnail;

class ThumbnailModel extends Model
{
  use GeneratesThumbnail;

  protected $table = 'thumbnail_models';

  protected $fillable = ['photo_path', 'thumbnail', 'avatar', 'avatar_thumb'];

  // On définit une config spécifique pour tester la flexibilité
  public function getThumbnailConfig(): array
  {
    return [
      [
        'source' => 'photo_path',
        'target' => 'thumbnail',
        'width'  => 200,
        'height' => 150,
        'disk'   => 'public',
        'prefix' => 'thumbnails/'
      ],
      [
        'source' => 'avatar',
        'target' => 'avatar_thumb',
        'width'  => 50,
        'height' => 50,
        'disk'   => 'local',
        'prefix' => 'avatars/thumbs/'
      ]
    ];
  }
}
