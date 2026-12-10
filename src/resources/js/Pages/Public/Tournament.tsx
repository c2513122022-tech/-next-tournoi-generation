import { Head, Link, router } from "@inertiajs/react";
import { useEffect, useState } from "react";
import Pusher from "pusher-js";

type Entry = { id: number; name: string };
type Game = {
    id: number;
    field: number;
    starts_at: string;
    phase: string;
    final_track?: string;
    round:number; forfeit_side:string|null;
    home_team_id: number;
    away_team_id: number;
    home_score: number | null;
    away_score: number | null;
};
export default function Tournament({
    tournament,
    teams,
    groups,
    games,
    rankings,
    players,
    notice,
    scorers,
    votes,
}: {
    tournament: { name: string; slug: string; location: string; rules: string };
    votes: {id:number;first_name:string;team:string;total:number}[];
    scorers: { id: number; first_name: string; team: string; goals: number }[];
    players: { id: number; first_name: string; last_name:string; number: number; team: string }[];
    notice: string | null;
    teams: Entry[];
    groups: Entry[];
    games: Game[];
    rankings: Record<
        number,
        (Entry & { points: number; difference: number })[]
    >;
}) {
    const [giant, setGiant] = useState(false);
    const [tab,setTab]=useState("Matchs");
    useEffect(()=>{const timer=window.setInterval(()=>{if(!document.hidden)router.reload({only:["games","rankings","players","scorers","votes","teams","groups"]});},5000);return ()=>clearInterval(timer);},[]);
    const base = "/public/" + tournament.slug;
    useEffect(() => {
        const appKey = import.meta.env.VITE_REVERB_APP_KEY;

        if (!appKey) return;

        const client = new Pusher(appKey, {
            cluster: "mt1",
            wsHost: location.hostname,
            wsPort: Number(import.meta.env.VITE_REVERB_PORT),
            forceTLS: false,
            enabledTransports: ["ws"],
            disableStats: true,
        });
        client
            .subscribe("tournoi." + tournament.slug)
            .bind("updated", () => router.reload());
        return () => client.disconnect();
    }, [tournament.slug]);
    const name = (id: number) => teams.find((t) => t.id === id)?.name;
    if (giant) {
        const upcoming=games.filter(g=>g.home_score===null).slice(0,6);
        const results=games.filter(g=>g.home_score!==null).slice(-6).reverse();
        return <main className="sports giant"><Head title={tournament.name}/><header><strong>{tournament.name}</strong><button onClick={()=>setGiant(false)}>Affichage normal</button></header><section><h1>En direct</h1><h2>Prochaines rencontres</h2>{upcoming.map(g=><article key={g.id}>{g.starts_at} · Terrain {g.field}<p>{name(g.home_team_id)} / {name(g.away_team_id)}</p></article>)}<h2>Derniers résultats</h2>{results.map(g=><article key={g.id}>{name(g.home_team_id)} <b>{g.home_score} – {g.away_score}</b> {name(g.away_team_id)}</article>)}</section>{teams.length>0&&<div className="ticker"><span>{teams.map(t=>t.name).join('　 /　 ')}</span></div>}</main>;
    }
    return (
        <main
            className="sports competition-view"
            style={giant ? { fontSize: "1.8rem" } : undefined}
        >
            <Head title={tournament.name} />
            <header>
                <Link href="/">← Annuaire</Link>
                <button onClick={() => setGiant(!giant)}>
                    {giant ? "Affichage normal" : "Écran géant"}
                </button>
            </header>
            <section className="competition-hero">
                <small>{tournament.location}</small>
                <h1>{tournament.name}</h1>
                <p>{tournament.rules}</p>
                <nav>
                    <a href={base + "/qr"}>Télécharger le QR public</a> ·{" "}
                    <a href={base + "/calendrier.pdf"}>Calendrier PDF</a> ·{" "}
                    <a href={base + "/resultats.pdf"}>Résultats PDF</a>
                </nav>
            </section>
            <nav className="competition-tabs">{['Matchs','Classements','Équipes','Phases finales','Buteurs & vote','Inscription'].map(t=><button key={t} aria-pressed={tab===t} onClick={()=>setTab(t)}>{t}</button>)}</nav>
            {tab==='Matchs' && <section>
                <small>(01) RENCONTRES</small>
                <h2>Calendrier et résultats</h2>
                {['group','playoff'].map(phase=>{const matches=games.filter(g=>g.phase===phase);return matches.length>0&&<div key={phase}><h3>{phase==='group'?'Phase de poules':'Phases finales'}</h3><div className="match-grid">{matches.map(g=><article className="match-card scorecard" key={g.id}><div className="score-meta"><span>{g.starts_at.slice(11,16)} · Terrain {g.field}</span><span>{g.home_score===null?'À venir':g.forfeit_side?'Forfait':'Terminé'}</span></div><div className="score-line"><span>{name(g.home_team_id)}</span><b>{g.home_score??'–'}</b></div><div className="score-line"><span>{name(g.away_team_id)}</span><b>{g.away_score??'–'}</b></div><small>{g.starts_at.slice(0,10).split('-').reverse().join('/')}{phase==='playoff'&&` · Tour ${g.round}`}</small></article>)}</div></div>})}
            </section>}
            {tab==='Classements' && <section>
                <small>(02) CLASSEMENTS</small>
                <h2>Les poules</h2>
                {groups.map((g) => (
                    <article key={g.id}>
                        <h3>{g.name}</h3>
                        <table><thead><tr><th>Rang</th><th>Équipe</th><th>Pts</th><th>Diff.</th></tr></thead><tbody>
                            {rankings[g.id]?.map((row, i) => (
                                <tr key={row.id}><td>{i+1}</td><td>{row.name}</td><td>{row.points}</td><td>{row.difference}</td></tr>
                            ))}
                        </tbody></table>
                    </article>
                ))}
            </section>}
            {tab==='Équipes' && <section>
                <small>(03) PARTICIPANTS</small>
                <h2>Équipes</h2>
                {teams.map((team) => (
                    <article key={team.id}><h3>{team.name}</h3><table><thead><tr><th>N°</th><th>Prénom</th><th>Nom</th></tr></thead><tbody>{players.filter(p=>p.team===team.name).map(p=><tr key={p.id}><td>{p.number}</td><td>{p.first_name}</td><td>{p.last_name}</td></tr>)}</tbody></table></article>
                ))}
            </section>}
            {tab==='Phases finales' && <section><h2>Tableau final</h2>{!games.some(g=>g.phase==='playoff')?<p>Les phases finales ne sont pas encore générées.</p>:<div className="bracket">{Array.from(new Set(games.filter(g=>g.phase==='playoff').map(g=>g.round))).sort((a,b)=>a-b).map(r=>{const matches=games.filter(g=>g.phase==='playoff'&&g.round===r);return <div className="bracket-round" key={r}><h3>{'Tour '+r}</h3>{matches.map(g=><article className="match-card" key={g.id}><small>{g.final_track==='consolation'?'Consolante':g.final_track==='bronze'?'Petite finale':'Tableau principal'}</small><p>{name(g.home_team_id)} <b>{g.home_score??'–'}</b></p><p>{name(g.away_team_id)} <b>{g.away_score??'–'}</b></p><small>{g.starts_at} · Terrain {g.field}</small></article>)}</div>})}</div>}</section>}
            {tab==='Buteurs & vote' && <section>
                <h2>Buteurs</h2>
                {scorers.map((p) => (
                    <p key={p.id}>
                        {p.first_name} · {p.team} · {p.goals} buts
                    </p>
                ))}
                <h2>Meilleur joueur</h2>{votes.map(v=><p key={v.id}>{v.first_name} · {v.team} · {v.total} voix</p>)}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.post(
                            base + "/vote",
                            {
                                player_id: String(
                                    new FormData(e.currentTarget).get("player"),
                                ),
                            },
                            { preserveScroll: true },
                        );
                    }}
                >
                    <select required name="player" aria-label="Joueur">
                        {players.map((p) => (
                            <option value={p.id} key={p.id}>
                                {p.number} · {p.first_name} {p.last_name} · {p.team}
                            </option>
                        ))}
                    </select>
                    <button disabled={!players.length}>Voter</button>
                </form>
            </section>}
            {tab==='Inscription' && <section>
                <h2>Inscrire une équipe</h2>
                <form
                    className="settings"
                    onSubmit={(e) => {
                        e.preventDefault();
                        const d = new FormData(e.currentTarget);
                        router.post(
                            base + "/inscription",
                            {
                                name: String(d.get("name")),
                                email: String(d.get("email")),
                            },
                            { preserveScroll: true },
                        );
                    }}
                >
                    <label>
                        Équipe
                        <input required name="name" />
                    </label>
                    <label>
                        Courriel du responsable
                        <input required name="email" type="email" />
                    </label>
                    <button>Envoyer la demande</button>
                </form>
                {notice && <p role="status">{notice}</p>}
            </section>}
        </main>
    );
}
