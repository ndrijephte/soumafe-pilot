<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyScrumEntree extends Model
{
    protected $table = 'daily_scrum_entrees';
    protected $fillable = ['daily_scrum_id', 'user_id', 'taches_hier', 'taches_jour', 'duree_restante', 'defis', 'saisie_manuelle'];
    protected $casts = ['saisie_manuelle' => 'boolean'];

    /** La colonne saisie_manuelle existe-t-elle ? (migration du 30/11/2026 ; sans elle, le Daily fonctionne comme avant) */
    public static function suiviManuel(): bool
    {
        static $ok = null;
        return $ok ??= \Illuminate\Support\Facades\Schema::hasColumn('daily_scrum_entrees', 'saisie_manuelle');
    }

    public function dailyScrum(): BelongsTo { return $this->belongsTo(DailyScrum::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
