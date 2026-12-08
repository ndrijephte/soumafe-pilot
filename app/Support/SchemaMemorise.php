<?php
namespace App\Support;

use Illuminate\Database\Schema\Builder;

/**
 * Schéma de base de données avec mémoire, pour les pages web : les questions « telle table / colonne existe-t-elle ? »
 * (Schema::hasTable, hasColumn…) interrogent le catalogue de MySQL, ce qui est lent sur un hébergement mutualisé.
 * Une page en pose plusieurs dizaines : chaque réponse est désormais mémorisée le temps de la requête.
 * Tout le reste est transmis tel quel au schéma de Laravel. Les commandes (migrations) n'utilisent pas cette mémoire.
 */
class SchemaMemorise
{
    private array $memoire = [];

    public function __construct(private Builder $schema) {}

    public function hasTable($table): bool
    {
        return $this->memoire['t:' . $table] ??= $this->schema->hasTable($table);
    }

    public function hasColumn($table, $column): bool
    {
        return in_array(strtolower($column), $this->colonnes($table), true);
    }

    public function hasColumns($table, array $columns): bool
    {
        $existantes = $this->colonnes($table);
        foreach ($columns as $c) if (!in_array(strtolower($c), $existantes, true)) return false;
        return true;
    }

    public function getColumnListing($table): array
    {
        return $this->memoire['l:' . $table] ??= $this->schema->getColumnListing($table);
    }

    /** Colonnes d'une table, en minuscules (une seule interrogation par table, au lieu d'une par colonne). */
    private function colonnes(string $table): array
    {
        return $this->memoire['c:' . $table] ??= array_map('strtolower', $this->getColumnListing($table));
    }

    public function __call($methode, $arguments)
    {
        $this->memoire = []; // toute modification du schéma (rare en page web) vide la mémoire
        return $this->schema->{$methode}(...$arguments);
    }
}
