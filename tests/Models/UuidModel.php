<?php

namespace Vendor\EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Vendor\EloquentTraits\Traits\UseUuid;

/**
 * Modèle Eloquent de test.
 *
 * Il utilise le trait UseUuid afin de vérifier :
 * - la génération automatique de l'UUID
 * - le respect d'un UUID déjà défini
 * - le comportement à l'instanciation
 */
class UuidModel extends Model
{
  use UseUuid;

  /**
   * Nom de la table utilisée uniquement pour les tests.
   *
   * @var string
   */
  protected $table = 'uuid_models';

  /**
   * Attributs autorisés pour le mass assignment.
   *
   * @var array<int, string>
   */
  protected $fillable = ['id', 'name'];

  /**
   * Désactivation des timestamps pour simplifier les tests.
   *
   * @var bool
   */
  public $timestamps = false;
}
