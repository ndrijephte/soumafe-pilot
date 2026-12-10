{{-- Aperçu d'une simulation d'import : tâches regroupées par user story (rien n'est enregistré) --}}
@if(session('apercu_import'))
@php $apercuImport = session('apercu_import'); $nbTachesApercu = collect($apercuImport)->sum(fn($g) => count($g['taches'])); @endphp
<details class="ap-imp" open>
    <summary>Aperçu de l'import <span>{{ count($apercuImport) }} groupe(s) · {{ $nbTachesApercu }} tâche(s) · rien n'a été enregistré</span></summary>
    <div class="ap-imp-corps">
        <table>
            <thead><tr><th style="width:90px">Story</th><th>Intitulé / tâche</th><th style="width:22%">Fonctionnalité / assigné</th><th style="width:48px;text-align:right">Pts</th></tr></thead>
            <tbody>
            @foreach($apercuImport as $g)
                <tr class="ap-imp-us">
                    <td>{{ $g['numero'] ?? '—' }}@if(!empty($g['numero']) && $g['nouvelle'])<span class="ap-imp-neuf" title="Absente du Product Backlog : elle y sera ajoutée">nouvelle</span>@endif</td>
                    <td>{{ \Illuminate\Support\Str::limit($g['story'], 140) }}</td>
                    <td>{{ $g['module'] ?? '' }}</td>
                    <td style="text-align:right">{{ $g['points'] ?? '' }}</td>
                </tr>
                @foreach($g['taches'] as $t)
                    <tr><td></td><td class="ap-imp-t">{{ $t['intitule'] }}</td><td>{{ $t['assigne'] }}</td><td></td></tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    </div>
</details>
<style>
.ap-imp{margin:0 0 12px;border:1px solid var(--bord);border-radius:10px;background:var(--carte,#fff)}
.ap-imp summary{cursor:pointer;padding:9px 12px;font-weight:600;font-size:13px}
.ap-imp summary span{font-weight:400;color:var(--gris);margin-left:6px;font-size:12px}
.ap-imp-corps{max-height:420px;overflow:auto;border-top:1px solid var(--bord)}
.ap-imp table{width:100%;border-collapse:collapse;font-size:12px}
.ap-imp th{position:sticky;top:0;background:var(--fond);text-align:left;padding:5px 8px;font-weight:600;color:var(--gris);border-bottom:1px solid var(--bord)}
.ap-imp td{padding:4px 8px;border-bottom:1px solid var(--bord);vertical-align:top}
.ap-imp-us td{background:var(--fond);font-weight:600}
.ap-imp-t{padding-left:20px!important}
.ap-imp-neuf{display:inline-block;margin-left:5px;padding:0 6px;border-radius:9px;background:#e0f2fe;color:#0369a1;font-size:10px;font-weight:600}
</style>
@endif
