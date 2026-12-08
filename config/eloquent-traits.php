<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Images (CompressImage, GeneratesThumbnail)
    |--------------------------------------------------------------------------
    |
    | "driver" : "gd" ou "imagick". Si intervention/image-laravel est installé,
    | le gestionnaire d'images de l'application (binding "image") est réutilisé
    | et ce réglage est ignoré.
    |
    */

    'images' => [
        'driver' => env('ELOQUENT_TRAITS_IMAGE_DRIVER', 'gd'),

        // Disque utilisé quand un modèle n'en précise aucun.
        'disk' => 'public',

        'compression' => [
            // Taille maximale (en Ko) au-delà de laquelle une image est compressée.
            'max_size' => 500,
            // Largeur maximale (en pixels) ; null pour ne jamais redimensionner.
            'max_width' => null,
            // Qualité WebP de départ, plancher et pas de dégradation.
            'quality' => 85,
            'min_quality' => 50,
            'quality_step' => 10,
        ],

        'thumbnails' => [
            'quality' => 80,
            // Délai (en secondes) pour télécharger une image distante.
            'http_timeout' => 10,
            // Supprime l'ancienne miniature quand elle est régénérée.
            'delete_previous' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fichiers (DeletesFilesOnModel)
    |--------------------------------------------------------------------------
    */

    'files' => [
        // Disques parcourus, dans l'ordre, pour supprimer un fichier.
        'disks' => ['public', 'local'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Horodatage d'auteur (TracksUserstamps)
    |--------------------------------------------------------------------------
    |
    | "guard" : garde d'authentification utilisée (null = garde par défaut).
    | "user_model" : modèle des relations creator / editor / destroyer
    | (null = modèle du fournisseur "users" de config/auth.php).
    |
    */

    'userstamps' => [
        'guard' => null,
        'user_model' => null,
    ],

];
