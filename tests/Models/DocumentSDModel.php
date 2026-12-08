<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\DeletesFilesOnModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentSDModel extends Model
{
    use DeletesFilesOnModel, SoftDeletes;

    protected $table = 'document_models';

    protected $guarded = [];

    protected array $fileFields = ['pdf', 'image'];
}
