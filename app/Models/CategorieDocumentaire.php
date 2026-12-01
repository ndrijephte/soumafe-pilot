<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catégorie du centre de ressources (procédure, modèle, note de service…), enregistrée par son libellé. */
class CategorieDocumentaire extends Model
{
    protected $table = 'categories_documentaires';
    protected $fillable = ['libelle'];
}
