<?php

namespace EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use EloquentTraits\Traits\CompressImage;

class CompressImageModel extends Model
{
  use CompressImage;

  protected $table = 'compress_images';

  protected $guarded = [];

  // Champs compressibles et disque par défaut
  protected array $compressibleImageFields = ['image', 'custom_image' => 'local'];
  protected string $defaultImageDisk = 'public';
  protected int $imageCompressionMaxSize = 50; // en KB pour les tests
}
