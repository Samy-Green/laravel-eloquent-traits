<?php

namespace Vendor\EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Vendor\EloquentTraits\Traits\DeletesFilesOnModel;

class DocumentModel extends Model
{
  use DeletesFilesOnModel;

  protected $table = 'document_models';

  protected $guarded = []; // pour simplifier les assignations de tests
}
