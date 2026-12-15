<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fil de suivi d'une échéance : création, modifications, reports, commentaires, clôture. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('echeance_suivis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('echeance_id')->constrained('echeances')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20); // creation, urgence, modification, report, commentaire, faite, abandonnee, reouverture
            $t->text('texte')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['echeance_id', 'created_at']);
        });

        // Échéances déjà saisies : leur création, leurs reports et leur clôture rejoignent le fil
        foreach (DB::table('echeances')->get() as $e) {
            $lignes = [['type' => $e->type === 'urgence' ? 'urgence' : 'creation', 'user_id' => $e->cree_par, 'texte' => null, 'created_at' => $e->created_at]];
            foreach (json_decode($e->reports ?? '[]', true) ?: [] as $r) {
                $lignes[] = ['type' => 'report', 'user_id' => null, 'created_at' => $r['le'] ?? $e->updated_at,
                    'texte' => 'Du ' . date('d/m/Y', strtotime($r['de'])) . ' au ' . date('d/m/Y', strtotime($r['a'])) . ' — ' . $r['motif'] . (isset($r['par']) ? ' (' . $r['par'] . ')' : '')];
            }
            if ($e->statut !== 'ouverte' && $e->cloture_le) {
                $lignes[] = ['type' => $e->statut, 'user_id' => $e->cloture_par, 'texte' => $e->motif_cloture, 'created_at' => $e->cloture_le];
            }
            foreach ($lignes as $l) DB::table('echeance_suivis')->insert($l + ['echeance_id' => $e->id]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('echeance_suivis');
    }
};
