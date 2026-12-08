<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\CompressImage;
use Illuminate\Database\Eloquent\Model;

class CompressImageModel extends Model
{
    use CompressImage;

    protected $table = 'compress_images';

    protected $guarded = [];

    protected array $compressibleImageFields = ['image', 'custom_image' => 'local'];

    protected string $defaultImageDisk = 'public';

    // En Ko, volontairement bas pour les tests.
    protected int $imageCompressionMaxSize = 50;
}
