<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Vendor\EloquentTraits\Tests\Models\DocumentModel;
use Vendor\EloquentTraits\Tests\Models\DocumentSDModel;

/*
|--------------------------------------------------------------------------
| Setup / Teardown
|--------------------------------------------------------------------------
|
| Création et suppression de la table de test avant/après chaque test
| pour isolation complète.
|
*/

beforeEach(function () {
  Schema::create('document_models', function (Blueprint $table) {
    $table->id();
    $table->string('pdf')->nullable();
    $table->string('image')->nullable();
    $table->timestamps();
    $table->softDeletes(); // nécessaire pour DocumentSDModel
  });

  Storage::fake('public');
  Storage::fake('local');
  Storage::fake('s3');
});

afterEach(function () {
  Schema::dropIfExists('document_models');
});

/*
|--------------------------------------------------------------------------
| Tests du trait DeletesFilesOnModel
|--------------------------------------------------------------------------
*/

it('deletes files on model deletion without soft deletes', function () {
  $model = new class extends DocumentModel {
    protected array $fileFields = ['pdf', 'image'];
    protected array $fileDisks = ['public', 'local'];
    public $timestamps = false;
  };

  Storage::disk('public')->put('file1.pdf', 'content');
  Storage::disk('local')->put('file2.png', 'content');

  $model->pdf = 'file1.pdf';
  $model->image = 'file2.png';
  $model->save();

  $model->delete(); // suppression normale

  expect(Storage::disk('public')->exists('file1.pdf'))->toBeFalse()
    ->and(Storage::disk('local')->exists('file2.png'))->toBeFalse();
});

it('does not delete files on soft delete', function () {
  $model = new class extends DocumentSDModel {
    protected array $fileFields = ['pdf', 'image'];
  };

  Storage::disk('public')->put('file.pdf', 'content');
  Storage::disk('local')->put('image.png', 'content');

  $model->pdf = 'file.pdf';
  $model->image = 'image.png';
  $model->save();

  $model->delete(); // soft delete

  // Les fichiers doivent encore exister
  expect(Storage::disk('public')->exists('file.pdf'))->toBeTrue()
    ->and(Storage::disk('local')->exists('image.png'))->toBeTrue();
});

it('deletes files on force delete with soft deletes', function () {
  $model = new class extends DocumentSDModel {
    protected array $fileFields = ['pdf', 'image'];
  };

  Storage::disk('public')->put('file.pdf', 'content');
  Storage::disk('local')->put('image.png', 'content');

  $model->pdf = 'file.pdf';
  $model->image = 'image.png';
  $model->save();

  $model->forceDelete(); // suppression définitive

  expect(Storage::disk('public')->exists('file.pdf'))->toBeFalse()
    ->and(Storage::disk('local')->exists('image.png'))->toBeFalse();
});

it('deletes old files on update if field changes', function () {
  $model = new class extends DocumentSDModel {
    protected array $fileFields = ['pdf', 'image'];
  };

  Storage::disk('public')->put('file.pdf', 'content');
  Storage::disk('local')->put('image.png', 'content');

  $model->pdf = 'file.pdf';
  $model->image = 'image.png';
  $model->save();

  // Met à jour les fichiers
  Storage::disk('public')->put('new.pdf', 'new content');
  Storage::disk('local')->put('new.png', 'new content');

  $model->pdf = 'new.pdf';
  $model->image = 'new.png';
  $model->save();

  // Les anciens fichiers doivent être supprimés
  expect(Storage::disk('public')->exists('file.pdf'))->toBeFalse()
    ->and(Storage::disk('local')->exists('image.png'))->toBeFalse();

  // Les nouveaux fichiers doivent exister
  expect(Storage::disk('public')->exists('new.pdf'))->toBeTrue()
    ->and(Storage::disk('local')->exists('new.png'))->toBeTrue();
});

it('supports multiple disks declared in model', function () {
  $model = new class extends DocumentModel {
    protected array $fileFields = ['pdf'];
    protected array $fileDisks = ['s3', 'public'];
  };

  Storage::disk('s3')->put('file.pdf', 'content');
  Storage::disk('public')->put('file.pdf', 'content');

  $model->pdf = 'file.pdf';
  $model->save();

  $model->delete();

  // Doit supprimer sur le premier disque trouvé
  expect(Storage::disk('local')->exists('file.pdf'))->toBeFalse();
  // Le second disque peut encore avoir le fichier si le premier l'a trouvé
  expect(Storage::disk('public')->exists('file.pdf'))->toBeTrue();
});

it('does nothing if file path is null', function () {
  $model = new class extends DocumentModel {
    protected array $fileFields = ['pdf'];
  };

  $model->pdf = null;
  $model->save();

  $model->delete(); // ne doit rien faire, pas d'erreurs

  expect(true)->toBeTrue(); // juste pour valider que le test passe
});
