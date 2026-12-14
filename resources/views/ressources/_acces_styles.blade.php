{{-- Choix de visibilité des ressources (dépôt, verrou en masse, droits par catégorie) --}}
<style>
.rs-verrou{display:inline-flex;vertical-align:-2px;margin-left:6px;color:#b45309;cursor:help}
.rs-acces{margin-top:14px;border:1px solid var(--bord);border-radius:10px;padding:10px 12px;background:#f8fafc}
.rs-acces-choix{display:flex;gap:8px;flex-wrap:wrap}
.rs-acces-choix label{display:inline-flex;align-items:center;gap:7px;padding:7px 12px;border:1px solid var(--bord);border-radius:999px;background:#fff;font-size:12.5px;cursor:pointer;color:#334155}
.rs-acces-choix label:has(input:checked){border-color:var(--accent);background:#eef5fc;color:var(--accent);font-weight:600}
.rs-acces-choix input{accent-color:var(--accent);margin:0}
.rs-qui{margin-top:10px}
.rs-qui[hidden]{display:none}
.rs-qui .sous{font-size:11.5px;font-weight:600;color:var(--gris);margin:8px 0 5px;text-transform:uppercase;letter-spacing:.03em}
.rs-equipe{border:0;background:none;color:var(--accent);font:600 11.5px inherit;font-family:inherit;text-transform:none;letter-spacing:0;cursor:pointer;margin-left:6px;padding:0}
.rs-equipe:hover{text-decoration:underline}
.rs-coches{display:flex;flex-wrap:wrap;gap:6px 14px}
.rs-coches.personnes{max-height:150px;overflow:auto;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 14px;padding:2px}
.rs-coches label{display:flex;align-items:center;gap:6px;font-size:12.5px;color:#334155;cursor:pointer;min-width:0}
.rs-coches label span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.rs-coches input{accent-color:var(--accent);margin:0;flex:none}
.rs-qui .note,.rs-acces .note{font-size:11.5px;color:var(--gris);margin:8px 0 0}
</style>
