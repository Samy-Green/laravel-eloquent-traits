<?php

namespace Vendor\EloquentTraits\Traits;

use Illuminate\Support\Str;

trait GeneratesSlug
{
  /**
   * Le nom du champ source utilisé pour générer le slug.
   * Les modèles peuvent le surcharger: protected string $slugSourceField = 'title';
   * * @var string
   */
  protected string $slugSourceField = 'name';

  /**
   * Le nom de la colonne du modèle où le slug est stocké.
   * Les modèles peuvent le surcharger: protected string $slugColumn = 'custom_slug';
   * * @var string
   */
  protected string $slugColumn = 'slug';


  /**
   * Hook de boot du trait.
   * Doit être préfixé par 'boot' et le nom du trait (PascalCase).
   *
   * @return void
   */
  protected static function bootGeneratesSlug()
  {
    // On écoute l'événement 'creating' pour la génération initiale du slug
    // et l'événement 'updating' pour mettre à jour si le champ source change.
    static::creating(function ($model) {
      $model->generateSlugIfMissing();
    });

    static::updating(function ($model) {
      $sourceField = $model->getSlugSourceField();
      $slugColumn = $model->getSlugColumn();

      // Générer le slug si :
      // 1 Le slug est vide
      // 2 OU le champ source a changé mais l'utilisateur n'a pas défini de slug manuellement

      if (empty($model->{$slugColumn}) || ($model->isDirty($sourceField) && !$model->isDirty($slugColumn))) {
        $model->generateSlug();
      }
    });
  }

  /**
   * Définit le slug du modèle si la colonne 'slug' est vide ou si le champ source a changé.
   * * @return void
   */
  protected function generateSlugIfMissing(): void
  {
    $slugColumn = $this->getSlugColumn();

    // Si le slug est déjà défini, ne rien faire
    if (!empty($this->{$slugColumn})) {
      return;
    }

    $this->generateSlug();
  }

  protected function generateSlug(): void
  {
    $sourceField = $this->getSlugSourceField();
    $slugColumn = $this->getSlugColumn();

    // Si le champ source est vide, ne rien faire
    if (empty($this->{$sourceField})) {
      return;
    }

    $this->{$slugColumn} = $this->generateUniqueSlug(
      $this->{$sourceField},
      $slugColumn
    );
  }

  /**
   * Génère un slug unique basé sur une chaîne de caractères.
   *
   * @param string $name
   * @param string $column
   * @return string
   */
  public function generateUniqueSlug(string $name, string $column = 'slug'): string
  {
    $slug = Str::slug($name ?? "slug");
    $original = $slug;

    $i = 2;

    // Vérifie l'existence du slug dans la table courante
    while (
      static::where($column, $slug)
      // Exclut le modèle courant lors de la mise à jour
      ->when($this->exists, fn($q) => $q->where($this->getKeyName(), '!=', $this->getKey()))
      ->exists()
    ) {
      $slug = $original . '-' . $i;
      $i++;
    }

    return $slug;
  }

  /**
   * Récupère le champ du modèle utilisé pour la génération du slug.
   *
   * @return string
   */
  protected function getSlugSourceField(): string
  {
    return property_exists($this, 'slugSourceField') ? $this->slugSourceField : 'name';
  }

  /**
   * Récupère la colonne de la base de données où le slug est stocké.
   *
   * @return string
   */
  protected function getSlugColumn(): string
  {
    return property_exists($this, 'slugColumn') ? $this->slugColumn : 'slug';
  }
}
