<?php

namespace EloquentTraits\Tests\Models;

use EloquentTraits\Traits\DeletesFilesOnModel;
use Illuminate\Database\Eloquent\Model;

class DocumentModel extends Model
{
    use DeletesFilesOnModel;

    protected $table = 'document_models';

    protected $guarded = [];

    protected array $fileFields = ['pdf', 'image'];
}
