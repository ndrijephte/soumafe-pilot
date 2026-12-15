<?php
namespace App\Console\Commands;

use App\Models\Echeance;
use Illuminate\Console\Command;

/**
 * Rappels des échéances, une fois par jour :
 * J-7 et J-3 au responsable (et au créateur si important ou critique), J-1 et jour J au responsable et au créateur, par e-mail aussi ;
 * échéance interne dépassée : responsable et créateur ; date limite dépassée : pilotes (direction en plus si critique), puis rappel une semaine après.
 * Seul le palier le plus proche est envoyé ; un report de date relance les paliers.
 */
class RappelsEcheances extends Command
{
    protected $signature = 'soumafe:rappels-echeances';
    protected $description = 'Rappels et escalade des échéances ouvertes';

    public function handle(): int
    {
        $n = 0;
        foreach (Echeance::with(['responsable', 'createur'])->ouvertes()->get() as $e) {
            $faits = $e->rappels ?? [];
            $cle = fn(string $p) => $p . ':' . $e->cible()->toDateString() . ':' . $e->date_limite->toDateString();
            $envoyer = function (string $palier, $qui, string $msg, bool $mail) use (&$faits, $cle, $e, &$n) {
                if (in_array($cle($palier), $faits, true)) return;
                Echeance::notifier($qui, $msg, $mail, ($e->niveau === 'critique' ? 'URGENT - ' : '') . $e->titre, $e->lien());
                $faits[] = $cle($palier); $n++;
            };
            $titre = '« ' . $e->titre . ' »';
            $date = $e->dateTexte();
            $officielle = $e->joursRestants($e->date_limite);
            $j = $e->joursRestants();
            $equipe = [$e->responsable, $e->createur];

            if ($officielle < 0) {
                $qui = collect($equipe)->merge(Echeance::pilotes($e->niveau === 'critique'));
                $envoyer('depassee', $qui, "Échéance dépassée : {$titre} devait être rendue le {$date} ({$e->responsable?->nomComplet()}).", true);
                if ($officielle <= -7) $envoyer('depassee7', $qui, "Toujours ouverte une semaine après la date limite : {$titre} ({$date}).", true);
            } elseif ($j < 0) {
                $envoyer('interne', $equipe, "Échéance interne dépassée pour {$titre} : date limite le {$date}.", true);
                if ($officielle === 0) $envoyer('officielle', $equipe, "Date limite officielle aujourd'hui : {$titre} ({$date}).", true);
            } else {
                // Palier le plus proche atteint ; les précédents sont réputés envoyés
                $paliers = ['j7' => 7, 'j3' => 3, 'j1' => 1, 'j0' => 0];
                $atteint = null;
                foreach ($paliers as $p => $seuil) if ($j <= $seuil) $atteint = $p;
                if ($atteint) {
                    foreach ($paliers as $p => $seuil) { if ($p === $atteint) break; if (!in_array($cle($p), $faits, true)) $faits[] = $cle($p); }
                    $quand = $j === 0 ? "aujourd'hui" : ($j === 1 ? 'demain' : "dans {$j} jours");
                    $interne = $e->cible()->ne($e->date_limite) ? ' (échéance interne ; date limite le ' . $date . ')' : ' (' . $date . ')';
                    $qui = in_array($atteint, ['j1', 'j0'], true) || $e->niveau !== 'normal' ? $equipe : [$e->responsable];
                    $envoyer($atteint, $qui, "À rendre {$quand} : {$titre}{$interne}.", in_array($atteint, ['j1', 'j0'], true));
                }
                if ($officielle === 0 && $e->cible()->ne($e->date_limite)) $envoyer('officielle', $equipe, "Date limite officielle aujourd'hui : {$titre} ({$date}).", true);
            }
            if ($faits !== ($e->rappels ?? [])) $e->forceFill(['rappels' => array_values($faits)])->saveQuietly();
        }
        $this->info("{$n} rappel(s) envoyé(s).");
        return 0;
    }
}
