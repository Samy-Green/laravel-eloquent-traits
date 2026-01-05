<?php

namespace Vendor\EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Vendor\EloquentTraits\Traits\DeletesFilesOnModel;

class DocumentSDModel extends Model
{
  use DeletesFilesOnModel, SoftDeletes;

  protected $table = 'document_models';

  protected $guarded = []; // pour simplifier les assignations de tests
}
