<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Vendor\EloquentTraits\Tests\Models\UuidModel;

/**
 * Tests du trait UseUuid.
 *
 * Ces tests valident :
 * - la génération automatique d'un UUID à l'instanciation
 * - la génération lors de la création en base
 * - la non-écrasement d'un UUID existant
 */
beforeEach(function () {
  /**
   * Création de la table temporaire utilisée pour les tests.
   * Elle est recréée avant chaque test afin de garantir l'isolation.
   */
  Schema::create('uuid_models', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->string('name')->nullable();
  });
});

afterEach(function () {
  /**
   * Suppression de la table après chaque test.
   */
  Schema::dropIfExists('uuid_models');
});

it('generates a uuid on model instantiation', function () {
  /**
   * Lorsqu'on instancie le modèle sans le sauvegarder,
   * le trait doit déjà générer un UUID.
   */
  $model = new UuidModel(['name' => 'Draft']);

  expect($model->id)
    ->toBeString()
    ->and(strlen($model->id))->toBe(36);
});

it('generates a uuid on model creation', function () {
  /**
   * Lorsqu'on crée le modèle en base,
   * un UUID doit être généré automatiquement.
   */
  $model = UuidModel::create(['name' => 'Test']);

  expect($model->id)
    ->toBeString()
    ->toMatch(
      '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'
    );
});

it('does not override an existing uuid', function () {
  /**
   * Si un UUID est fourni manuellement,
   * le trait ne doit jamais l'écraser.
   */
  $uuid = '123e4567-e89b-12d3-a456-426614174000';

  $model = UuidModel::create([
    'id' => $uuid,
    'name' => 'Custom UUID',
  ]);

  expect($model->id)->toBe($uuid);
});
