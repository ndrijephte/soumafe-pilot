<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, MorphTo};

/**
 * Localisation d'une panne, d'une maintenance ou d'une pénalité.
 * Déclarée d'abord (commune, repère, éventuellement position GPS du déclarant), puis confirmée sur le terrain par le gestionnaire.
 */
class LocalisationParc extends Model
{
    protected $table = 'localisations_parc';
    protected $fillable = [
        'localisable_type', 'localisable_id', 'commune', 'repere', 'latitude', 'longitude', 'precision_m', 'source',
        'declare_par', 'declare_le', 'confirme_par', 'confirme_le',
    ];
    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'declare_le' => 'datetime', 'confirme_le' => 'datetime'];

    public const SOURCES = ['commune' => 'Commune seulement', 'gps' => 'Position GPS', 'carte' => 'Placé sur la carte'];

    public function localisable(): MorphTo { return $this->morphTo(); }
    public function declarant(): BelongsTo { return $this->belongsTo(User::class, 'declare_par'); }
    public function confirmateur(): BelongsTo { return $this->belongsTo(User::class, 'confirme_par'); }

    public function estConfirmee(): bool { return $this->confirme_le !== null; }

    /** Le point est exact (GPS ou placé à la main) ; sinon c'est le centre de la commune. */
    public function estPrecise(): bool { return $this->latitude !== null && $this->source !== 'commune'; }

    /** Point à afficher : la position relevée, sinon le centre de la commune connue. [lat, lng] ou null. */
    public function point(?array $centres = null): ?array
    {
        if ($this->latitude !== null && $this->longitude !== null) return [$this->latitude, $this->longitude];
        $centres ??= self::centres();
        return $centres[mb_strtolower((string) $this->commune)] ?? null;
    }

    /** Centres connus des communes : [nom en minuscules => [lat, lng]]. */
    public static function centres(): array
    {
        return CommuneParc::whereNotNull('latitude')->get(['nom', 'latitude', 'longitude'])
            ->mapWithKeys(fn($c) => [mb_strtolower($c->nom) => [(float) $c->latitude, (float) $c->longitude]])->all();
    }

    /** Données pour les formulaires (pré-remplissage côté navigateur). */
    public function pourFormulaire(): array
    {
        return [
            'commune' => $this->commune, 'repere' => $this->repere,
            'lat' => $this->latitude, 'lng' => $this->longitude, 'precision' => $this->precision_m, 'source' => $this->source,
            'confirmee' => $this->estConfirmee(),
            'confirme' => $this->estConfirmee() ? trim(($this->confirmateur?->nomComplet() ?? '') . ' le ' . $this->confirme_le->format('d/m/Y à H:i')) : null,
            'declare' => $this->declare_le ? trim(($this->declarant?->nomComplet() ?? '') . ' le ' . $this->declare_le->format('d/m/Y à H:i')) : null,
        ];
    }
}
