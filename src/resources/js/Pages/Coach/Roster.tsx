import { Link, router, useForm } from "@inertiajs/react";
import { useEffect, useState } from "react";
const initial = {
    first_name: "",
    last_name: "",
    number: "",
    position: "",
    birth_date: "",
    license: "",
};
const labels = {
    first_name: "Prénom",
    last_name: "Nom",
    number: "Numéro",
    position: "Poste",
    birth_date: "Date de naissance",
    license: "Licence",
};
type Player = typeof initial & { id: number };
export default function Roster({
    team,
    players,
    notifications, tournament, games, teams, ranking,
}: {
    team: { id: number; name: string } & Record<
        "manager" | "email" | "phone" | "city",
        string | null
    >;
    tournament: {name:string;slug:string};
    games: {id:number; starts_at:string; field:number; phase:string; home_team_id:number; away_team_id:number; home_score:number|null; away_score:number|null; played:boolean}[];
    teams: {id:number;name:string}[];
    ranking: {id:number;name:string;points:number;played:number;difference:number}[];
    players: Player[];
    notifications: { id: number; message: string }[];
}) {
    const form = useForm(initial),
        [edit, setEdit] = useState<number | null>(null);
    const base = "/equipes/" + team.id + "/joueurs";
    const [tab,setTab] = useState('Calendrier');
    useEffect(() => { const timer = window.setInterval(() => { if (!document.hidden) router.reload({only:['games','ranking','notifications','teams']}); }, 5000); return () => clearInterval(timer); }, []);
    const next = games.find(g => !g.played);
    const opponent = (g: typeof games[number]) => teams.find(t=>t.id === (g.home_team_id===team.id?g.away_team_id:g.home_team_id))?.name;
    function reset() {
        form.reset();
        setEdit(null);
    }
    return (
        <main className="sports competition-view">
            <header>
                <Link href="/">Annuaire</Link>
                <Link href="/coach/sortir" method="post" as="button">
                    Quitter l’espace coach
                </Link>
            </header>
            <section className="competition-hero"><small>{tournament.name} / ESPACE COACH</small><h1>{team.name}</h1><p>{players.length} joueurs · {games.filter(g=>g.played).length}/{games.length} rencontres jouées</p><Link href={'/public/'+tournament.slug}>Voir le tournoi public →</Link></section>
            <nav className="competition-tabs">{['Calendrier','Classement','Effectif','Notifications','Coordonnées'].map(t=><button key={t} aria-pressed={tab===t} onClick={()=>setTab(t)}>{t}{t==='Notifications'?' ('+notifications.length+')':''}</button>)}</nav>
            {tab==='Calendrier' && <section><h2>Mes rencontres</h2>{next && <div className="next-game"><small>PROCHAINE RENCONTRE</small><h3>{opponent(next)}</h3><p>{next.starts_at} · Terrain {next.field}</p></div>}<div className="match-grid">{games.map(g=><article className="match-card" key={g.id}><small>{g.phase==='group'?'Poule':'Phase finale'} · Terrain {g.field}</small><h3>{opponent(g)}</h3><p>{g.starts_at}</p><strong>{g.played?(g.home_team_id===team.id?`${g.home_score} – ${g.away_score}`:`${g.away_score} – ${g.home_score}`):'À jouer'}</strong></article>)}</div>{!games.length&&<p>Le calendrier n’a pas encore été publié.</p>}</section>}
            {tab==='Classement' && <section><h2>Ma poule</h2><table><thead><tr><th>Rang</th><th>Équipe</th><th>MJ</th><th>Pts</th><th>Diff.</th></tr></thead><tbody>{ranking.map((r,i)=><tr key={r.id} className={r.id===team.id?'own-team':''}><td>{i+1}</td><td>{r.name}</td><td>{r.played}</td><td>{r.points}</td><td>{r.difference}</td></tr>)}</tbody></table></section>}
            {tab==='Coordonnées' && <section><h2>Mon équipe</h2>
                <form
                    className="settings"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.patch(
                            "/equipes/" + team.id + "/coordonnees",
                            Object.fromEntries(
                                Array.from(
                                    new FormData(e.currentTarget).entries(),
                                    ([k, v]) => [k, String(v)],
                                ),
                            ),
                        );
                    }}
                >
                    {(
                        ["manager", "email", "phone", "city"] as const
                    ).map((k, i) => (
                        <label key={k}>
                            {
                                [
                                    "Responsable",
                                    "Courriel",
                                    "Téléphone",
                                    "Ville",
                                ][i]
                            }
                            <input name={k} defaultValue={team[k] ?? ""} />
                        </label>
                    ))}
                    <button>Enregistrer les coordonnées</button>
                </form>
                </section>}
                {tab==='Effectif' && <section><h2>Mon effectif</h2><div className="table-scroll"><table><thead><tr><th>N°</th><th>Prénom</th><th>Nom</th><th>Poste</th><th>Actions</th></tr></thead><tbody>{players.map((p) => (
                    <tr key={p.id}><td>{p.number}</td><td>{p.first_name}</td><td>{p.last_name}</td><td>{p.position || "—"}</td><td>
                        <button
                            onClick={() => {
                                const data = { ...initial };
                                for (const k of Object.keys(
                                    initial,
                                ) as (keyof typeof initial)[])
                                    data[k] = String(p[k] ?? "");
                                form.setData(data);
                                setEdit(p.id);
                            }}
                        >
                            Modifier
                        </button>{" "}
                        <button
                            onClick={() => {
                                if (confirm("Supprimer ce joueur ?"))
                                    router.delete(base + "/" + p.id, {
                                        onSuccess: reset,
                                    });
                            }}
                        >
                            Supprimer
                        </button>
                    </td></tr>
                ))}</tbody></table></div>
                <form
                    className="settings"
                    onSubmit={(e) => {
                        e.preventDefault();
                        if (edit)
                            form.put(base + "/" + edit, { onSuccess: reset });
                        else form.post(base, { onSuccess: reset });
                    }}
                >
                    {(Object.keys(initial) as (keyof typeof initial)[]).map(
                        (k) => (
                            <label key={k}>
                                {labels[k]}
                                {k === "position" ? <select value={form.data[k]} onChange={e=>form.setData(k,e.target.value)}>{["","Gardien","Défenseur","Milieu","Attaquant", ...(form.data.position && !["Gardien","Défenseur","Milieu","Attaquant"].includes(form.data.position)?[form.data.position]:[])].map(v=><option key={v} value={v}>{v||"Non renseigné"}</option>)}</select> : <input
                                    value={form.data[k]}
                                    onChange={(e) =>
                                        form.setData(k, e.target.value)
                                    }
                                    type={
                                        k === "birth_date"
                                            ? "date"
                                            : k === "number"
                                              ? "number"
                                              : "text"
                                    }
                                />}
                                {form.errors[k]}
                            </label>
                        ),
                    )}
                    <button>
                        {edit ? "Enregistrer" : "Ajouter le joueur"}
                    </button>
                    {edit && (
                        <button type="button" onClick={reset}>
                            Annuler
                        </button>
                    )}
                </form>
            </section>}
            {tab==='Notifications' && <section>
                <h2>Notifications internes</h2>
                {notifications.map((n) => (
                    <article className="match-card" key={n.id}>{n.message}</article>
                ))}
            </section>}
        </main>
    );
}
