<?php

use EloquentTraits\Tests\Models\DocumentModel;
use EloquentTraits\Tests\Models\DocumentSDModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::create('document_models', function (Blueprint $table) {
        $table->id();
        $table->string('pdf')->nullable();
        $table->string('image')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Storage::fake('public');
    Storage::fake('local');
    Storage::fake('s3');
});

it('deletes files on delete without soft deletes', function () {
    Storage::disk('public')->put('file1.pdf', 'content');
    Storage::disk('local')->put('file2.png', 'content');

    DocumentModel::create(['pdf' => 'file1.pdf', 'image' => 'file2.png'])->delete();

    Storage::disk('public')->assertMissing('file1.pdf');
    Storage::disk('local')->assertMissing('file2.png');
});

it('keeps files on soft delete', function () {
    Storage::disk('public')->put('file.pdf', 'content');

    DocumentSDModel::create(['pdf' => 'file.pdf'])->delete();

    Storage::disk('public')->assertExists('file.pdf');
});

it('deletes files on force delete', function () {
    Storage::disk('public')->put('file.pdf', 'content');

    $model = DocumentSDModel::create(['pdf' => 'file.pdf']);
    $model->delete();
    $model->forceDelete();

    Storage::disk('public')->assertMissing('file.pdf');
});

it('deletes replaced files on update', function () {
    Storage::disk('public')->put('file.pdf', 'content');
    Storage::disk('public')->put('new.pdf', 'content');

    $model = DocumentSDModel::create(['pdf' => 'file.pdf']);
    $model->update(['pdf' => 'new.pdf']);

    Storage::disk('public')->assertMissing('file.pdf');
    Storage::disk('public')->assertExists('new.pdf');
});

it('keeps a replaced file still referenced by another field', function () {
    Storage::disk('public')->put('shared.png', 'content');

    $model = DocumentModel::create(['pdf' => 'shared.png']);
    $model->update(['pdf' => null, 'image' => 'shared.png']);

    Storage::disk('public')->assertExists('shared.png');
});

it('does not delete anything when the update fails in a transaction', function () {
    Storage::disk('public')->put('file.pdf', 'content');
    $model = DocumentModel::create(['pdf' => 'file.pdf']);

    try {
        DB::transaction(function () use ($model) {
            $model->update(['pdf' => 'other.pdf']);

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    Storage::disk('public')->assertExists('file.pdf');
});

it('deletes on the first disk found by default', function () {
    $model = new class extends DocumentModel
    {
        protected array $fileDisks = ['s3', 'public'];
    };

    Storage::disk('s3')->put('file.pdf', 'content');
    Storage::disk('public')->put('file.pdf', 'content');

    $model->fill(['pdf' => 'file.pdf'])->save();
    $model->delete();

    Storage::disk('s3')->assertMissing('file.pdf');
    Storage::disk('public')->assertExists('file.pdf');
});

it('can delete on every disk', function () {
    $model = new class extends DocumentModel
    {
        protected array $fileDisks = ['s3', 'public'];

        protected bool $deleteFilesOnAllDisks = true;
    };

    Storage::disk('s3')->put('file.pdf', 'content');
    Storage::disk('public')->put('file.pdf', 'content');

    $model->fill(['pdf' => 'file.pdf'])->save();
    $model->delete();

    Storage::disk('s3')->assertMissing('file.pdf');
    Storage::disk('public')->assertMissing('file.pdf');
});

it('ignores null paths and remote urls', function () {
    $model = DocumentModel::create(['pdf' => null, 'image' => 'https://example.com/a.png']);

    expect($model->delete())->toBeTrue();
});
