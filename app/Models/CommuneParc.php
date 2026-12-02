<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Commune du référentiel de la carte du parc, avec son point central (placement approximatif). */
class CommuneParc extends Model
{
    protected $table = 'communes_parc';
    protected $fillable = ['nom', 'latitude', 'longitude', 'actif', 'ordre'];
    protected $casts = ['actif' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];

    public static function actives()
    {
        if (!Schema::hasTable('communes_parc')) return collect();
        return static::where('actif', true)->orderBy('ordre')->orderBy('nom')->get();
    }

    /** Ajoute une commune saisie à la main (sans point central : elle se placera dès la première confirmation sur le terrain). */
    public static function ajouter(string $nom): self
    {
        $nom = trim(preg_replace('/\s+/u', ' ', $nom));
        $existante = static::all()->first(fn($c) => mb_strtolower($c->nom) === mb_strtolower($nom));
        if ($existante) {
            if (!$existante->actif) $existante->update(['actif' => true]);
            return $existante;
        }
        return static::create(['nom' => $nom, 'actif' => true, 'ordre' => (static::max('ordre') ?? 0) + 1]);
    }
}
