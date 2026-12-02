<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Carte du parc : où se produisent pannes, maintenances et pénalités.
 * - communes_parc : référentiel des communes, avec un point central (placement approximatif quand seule la commune est connue).
 * - localisations_parc : la localisation d'une opération, en deux temps — déclarée (commune, repère, éventuellement
 *   la position GPS du déclarant), puis confirmée sur le terrain par le gestionnaire (point exact).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('communes_parc')) {
            Schema::create('communes_parc', function (Blueprint $t) {
                $t->id();
                $t->string('nom', 100)->unique();
                $t->decimal('latitude', 10, 7)->nullable();
                $t->decimal('longitude', 10, 7)->nullable();
                $t->boolean('actif')->default(true);
                $t->unsignedInteger('ordre')->default(0);
                $t->timestamps();
            });
            // Centres approximatifs : les 13 communes du District d'Abidjan, puis les grandes villes
            $communes = [
                ['Abobo', 5.4235, -4.0185], ['Adjamé', 5.3600, -4.0230], ['Anyama', 5.4945, -4.0518], ['Attécoubé', 5.3370, -4.0430],
                ['Bingerville', 5.3560, -3.8880], ['Cocody', 5.3600, -3.9790], ['Koumassi', 5.2960, -3.9530], ['Marcory', 5.3030, -3.9830],
                ['Plateau', 5.3240, -4.0190], ['Port-Bouët', 5.2560, -3.9330], ['Songon', 5.3170, -4.2630], ['Treichville', 5.2960, -4.0060],
                ['Yopougon', 5.3460, -4.0820],
                ['Grand-Bassam', 5.2030, -3.7380], ['Dabou', 5.3250, -4.3770], ['Yamoussoukro', 6.8270, -5.2890], ['Bouaké', 7.6900, -5.0300],
                ['San-Pédro', 4.7480, -6.6360], ['Daloa', 6.8770, -6.4500], ['Korhogo', 9.4580, -5.6290],
            ];
            $now = now();
            DB::table('communes_parc')->insert(array_map(fn($c, $i) => [
                'nom' => $c[0], 'latitude' => $c[1], 'longitude' => $c[2], 'actif' => true, 'ordre' => $i + 1,
                'created_at' => $now, 'updated_at' => $now,
            ], $communes, array_keys($communes)));
        }

        if (!Schema::hasTable('localisations_parc')) {
            Schema::create('localisations_parc', function (Blueprint $t) {
                $t->id();
                $t->string('localisable_type', 30);
                $t->unsignedBigInteger('localisable_id');
                $t->string('commune', 100)->nullable();
                $t->string('repere', 255)->nullable();
                $t->decimal('latitude', 10, 7)->nullable();
                $t->decimal('longitude', 10, 7)->nullable();
                $t->unsignedInteger('precision_m')->nullable();
                // commune : point central de la commune (approximatif) ; gps : position du téléphone ; carte : placé à la main
                $t->string('source', 10)->default('commune');
                $t->foreignId('declare_par')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('declare_le')->nullable();
                $t->foreignId('confirme_par')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('confirme_le')->nullable();
                $t->timestamps();
                $t->unique(['localisable_type', 'localisable_id']);
                $t->index('commune');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('localisations_parc');
        Schema::dropIfExists('communes_parc');
    }
};
