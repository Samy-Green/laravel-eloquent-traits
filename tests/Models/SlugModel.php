<?php

namespace Vendor\EloquentTraits\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Vendor\EloquentTraits\Traits\GeneratesSlug;

/**
 * Modèle Eloquent de test pour le trait GenerateSlug.
 *
 * Il permet de vérifier :
 * - la génération automatique du slug à la création
 * - la mise à jour du slug si nécessaire
 * - l’unicité du slug
 * - le respect des colonnes personnalisées
 */
class SlugModel extends Model
{
  use GeneratesSlug;

  /**
   * Table utilisée uniquement pour les tests.
   *
   * @var string
   */
  protected $table = 'slug_models';

  /**
   * Champs autorisés pour le mass assignment.
   *
   * @var array<int, string>
   */
  protected $fillable = ['name', 'slug', 'custom_slug'];

  /**
   * Désactivation des timestamps pour simplifier les tests.
   *
   * @var bool
   */
  public $timestamps = false;

  /**
   * Exemple de surcharge possible (commentée par défaut).
   *
   * protected string $slugSourceField = 'name';
   * protected string $slugColumn = 'custom_slug';
   */
}
