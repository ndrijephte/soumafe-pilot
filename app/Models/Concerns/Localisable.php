<?php
namespace App\Models\Concerns;

use App\Models\LocalisationParc;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Opération du parc qui peut être placée sur la carte (panne, maintenance, pénalité). */
trait Localisable
{
    protected static function bootLocalisable(): void
    {
        static::deleted(fn($m) => $m->localisation()->delete());
    }

    public function localisation(): MorphOne
    {
        return $this->morphOne(LocalisationParc::class, 'localisable');
    }
}
