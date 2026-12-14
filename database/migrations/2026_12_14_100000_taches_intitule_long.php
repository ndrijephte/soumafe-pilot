<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Les plannings décrivent des tâches au-delà de 255 caractères : elles étaient refusées à l'import. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taches', fn(Blueprint $t) => $t->string('intitule', 1000)->change());
    }

    public function down(): void
    {
        // Pas de retour à 255 : il couperait, ou refuserait, les intitulés longs déjà enregistrés
    }
};
