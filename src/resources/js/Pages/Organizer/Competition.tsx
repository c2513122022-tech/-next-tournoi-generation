import { Head, Link, router, useForm } from "@inertiajs/react";
import { useState } from "react";

const money = (cents: number) => new Intl.NumberFormat("fr-FR", {style: "currency", currency: "EUR"}).format(cents / 100);

const defaults = {
    name: "",
    manager: "",
    email: "",
    phone: "",
    city: "",
    notes: "",
    expected_cents: "0",
    paid_cents: "0",
    payment_method: "",
    payment_notes: "",
};
const labels = {
    name: "Équipe",
    manager: "Responsable",
    email: "Courriel",
    phone: "Téléphone",
    city: "Ville",
    notes: "Notes",
    expected_cents: "Montant attendu (€)",
    paid_cents: "Montant versé (€)",
    payment_method: "Mode de règlement",
    payment_notes: "Notes de paiement",
};
type Team = typeof defaults & {
    payment_status: string;
    remaining_cents: number;
    id: number;
    players: { id: number; first_name: string; last_name: string }[];
};
type Game = {
    id: number;
    home_team_id: number;
    away_team_id: number;
    starts_at: string;
    field: number;
    phase: string;
    round: number;
    final_track?: string;
    played: boolean;
    home_score: number | null;
    away_score: number | null;
};
export default function Competition({
    tournament,
    teams,
    games,
    code,
    errors,
    registrations,
    plan,
    history,
    goals,
}: {
    tournament: { id: number; name: string; final_settings?: Record<string, any> };
    goals: {
        id: number;
        first_name: string;
        last_name: string;
        game_id: number;
        minute: number | null;
    }[];
    history: {
        id: number;
        game_id: number;
        home_score: number;
        away_score: number;
        created_at: string;
    }[];
    plan: { id: number; starts_at: string; field: number }[];
    registrations: {
        id: number;
        name: string;
        email: string;
        status: string;
    }[];
    teams: Team[];
    games: Game[];
    code: string | null;
    errors: Record<string, string>;
}) {
    const [qualified, setQualified] = useState(Number(tournament.final_settings?.qualified ?? 2));
    const [format,setFormat]=useState(tournament.final_settings?.format ?? 'knockout');
    const [legs,setLegs]=useState(tournament.final_settings?.legs ?? 'single');
    const [crossing,setCrossing]=useState(tournament.final_settings?.crossing ?? 'ranking');
    const [nonqualified,setNonqualified]=useState(tournament.final_settings?.nonqualified ?? 'exit');
    const [bronze,setBronze]=useState(Boolean(tournament.final_settings?.bronze));
    const [manual,setManual]=useState<number[]>([]);
    const groupGames = games.filter(g => g.phase === "group");
    const finalGames = games.filter(g => g.phase === "playoff");
    const base = "/tournois/" + tournament.id;
    const form = useForm(defaults);
    const [edit, setEdit] = useState<number | null>(null);
    const name = (id: number) => teams.find((t) => t.id === id)?.name;
    function reset() {
        form.reset();
        setEdit(null);
    }
    return (
        <main className="sports competition">
            <Head title={tournament.name} />
            <header>
                <Link href="/dashboard">← Mes tournois</Link>
            </header>
            <section>
                <small>(01) ORGANISATION</small>
                <h1>{tournament.name}</h1>
                {registrations.length > 0 && (
                    <>
                        <h2>Inscriptions</h2>
                        {registrations.map((r) => (
                            <article key={r.id}>
                                {r.name} · {r.email} · {r.status}{" "}
                                {r.status === "pending" &&
                                    [true, false].map((accept) => (
                                        <button
                                            key={String(accept)}
                                            onClick={() =>
                                                router.post(
                                                    base +
                                                        "/inscriptions/" +
                                                        r.id,
                                                    { accept },
                                                )
                                            }
                                        >
                                            {accept ? "Accepter" : "Refuser"}
                                        </button>
                                    ))}
                            </article>
                        ))}
                        {errors.registration}
                    </>
                )}
                <div className="team-heading"><h2>Équipes</h2><span>{teams.length} inscrites</span></div><div className="team-list">
                {teams.map((t) => (
                    <article className="team-card" key={t.id}>
                        <strong className="team-name">{t.name}</strong><div className="team-actions">
                        <Link href={"/equipes/" + t.id + "/effectif"}>
                            Gérer les joueurs
                        </Link>{" "}
                        <button
                            onClick={() => {
                                if (confirm("Supprimer cette équipe ?"))
                                    router.delete(base + "/equipes/" + t.id);
                            }}
                        >
                            Supprimer
                        </button>
                        </div>{errors.team}
                        <p>
                            {t.players.length} joueurs · {t.payment_status} · Reste {money(t.remaining_cents)}
                        </p>
                        <button
                            onClick={() => {
                                const values = { ...defaults };
                                for (const k of Object.keys(
                                    defaults,
                                ) as (keyof typeof defaults)[])
                                    values[k] = k.endsWith("_cents") ? String(Number(t[k] ?? 0) / 100) : String(t[k] ?? "");
                                form.setData(values);
                                setEdit(t.id);
                                requestAnimationFrame(() => document.querySelector(".team-form")?.scrollIntoView({block: "center", behavior: "smooth"}));
                            }}
                        >
                            Modifier
                        </button>
                    </article>
                ))}
                </div>
                {code && (
                    <p>
                        Code coach à transmettre en privé <code>{code}</code>
                    </p>
                )}
                <h3>{edit ? "Modifier une équipe" : "Nouvelle équipe"}</h3>
                <form
                    className="settings team-form"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform(data => ({ ...data, expected_cents: Math.round(Number(data.expected_cents) * 100), paid_cents: Math.round(Number(data.paid_cents) * 100) }));
                        if (edit)
                            form.put(base + "/equipes/" + edit, {
                                onSuccess: reset,
                            });
                        else form.post(base + "/equipes", { onSuccess: reset });
                    }}
                >
                    {(Object.keys(defaults) as (keyof typeof defaults)[]).map(
                        (k) => (
                            <label key={k}>
                                {labels[k]}
                                <input
                                    value={form.data[k]}
                                    onChange={(e) =>
                                        form.setData(k, e.target.value)
                                    }
                                    required={k === "name" || k.endsWith("_cents")}
                                    min={k.endsWith("_cents") ? 0 : undefined}
                                    step={k.endsWith("_cents") ? "0.01" : undefined}
                                    max={k.endsWith("_cents") ? 1000000 : undefined}
                                    type={
                                        k.endsWith("_cents")
                                            ? "number"
                                            : k === "email"
                                              ? "email"
                                              : "text"
                                    }
                                />
                                {form.errors[k]}
                            </label>
                        ),
                    )}
                    <button>{edit ? "Enregistrer" : "Ajouter l’équipe"}</button>
                    {edit && (
                        <button type="button" onClick={reset}>
                            Annuler
                        </button>
                    )}
                </form>
            </section>
            <section>
                <small>(02) COMPÉTITION</small>
                <h2>Calendrier</h2>
                <button
                    onClick={() => {
                        if (
                            !games.length ||
                            window.confirm(
                                "Remplacer le tirage et les horaires ?",
                            )
                        )
                            router.post(base + "/tirage");
                    }}
                >
                    Tirer les poules et planifier
                </button>
                <div className="final-config"><h3>Phases finales</h3><p>{groupGames.filter(g=>g.played).length}/{groupGames.length} matchs de poule terminés</p>{finalGames.length ? <p>{finalGames.every(g=>g.played) ? "Rencontres finales enregistrées" : "Tableau final généré"}</p> : <><label>Qualifiés par poule <input type="number" min="1" max="32" value={qualified} onChange={e=>setQualified(Number(e.target.value))}/></label><label>Format<select value={format} onChange={e=>setFormat(e.target.value)}><option value="knockout">Élimination directe</option><option value="league">Championnat final</option></select></label><label>Rencontres<select value={legs} onChange={e=>setLegs(e.target.value)}><option value="single">Match simple</option><option value="double">Aller-retour</option></select></label><label>Croisements<select value={crossing} onChange={e=>setCrossing(e.target.value)}><option value="ranking">Selon classement</option><option value="random">Tirage au sort</option><option value="manual">Manuel</option></select></label>{crossing==='manual'&&<div><p>Sélectionnez les qualifiés dans l’ordre souhaité (premier contre dernier, exemptions en tête).</p>{teams.map(t=><button type="button" key={t.id} disabled={manual.includes(t.id)} onClick={()=>setManual([...manual,t.id])}>{t.name}</button>)}<p>{manual.map(name).join(' → ')}</p><button type="button" onClick={()=>setManual([])}>Recommencer</button></div>}<label>Non-qualifiés<select value={nonqualified} onChange={e=>setNonqualified(e.target.value)}><option value="exit">Éliminés</option><option value="consolation">Consolante</option><option value="ranking">Matchs de classement</option></select></label>{format==='knockout'&&<label><input type="checkbox" checked={bronze} onChange={e=>setBronze(e.target.checked)}/> Petite finale</label>}<p>Les exemptions sont attribuées automatiquement si nécessaire.</p><button disabled={!groupGames.length || groupGames.some(g=>!g.played)} onClick={() => router.post(base + "/phases-finales", {qualified,format,legs,crossing,nonqualified,bronze,manual})}>Générer les phases finales</button></>}</div>
                {errors.playoff || errors.score}
                {errors.draw && <p role="alert">{errors.draw}</p>}
                {[...groupGames, ...finalGames].map((g) => (
                    <article key={g.id}>
                        <small>{g.phase === "group" ? "Poule" : `${g.final_track==='consolation'?'Consolante':g.final_track==='bronze'?'Petite finale':'Phase finale'} · Tour ${g.round}`} · {g.played ? "Terminé" : "À venir"}</small>
                        <strong>
                            {name(g.home_team_id)} / {name(g.away_team_id)}
                        </strong>
                        <p>
                            {g.starts_at.slice(0,10)} · {g.starts_at.slice(11,16)} · Terrain {g.field}
                        </p>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                const values = new FormData(e.currentTarget);
                                router.post(
                                    base + "/matchs/" + g.id + "/score",
                                    {
                                        home_score: String(values.get("home")),
                                        away_score: String(values.get("away")),
                                    },
                                    { preserveScroll: true },
                                );
                            }}
                        >
                            <input
                                aria-label="Score domicile"
                                name="home"
                                type="number"
                                min="0"
                                max="999"
                                required
                                defaultValue={g.home_score ?? ""}
                            />{" "}
                            –{" "}
                            <input
                                aria-label="Score extérieur"
                                name="away"
                                type="number"
                                min="0"
                                max="999"
                                required
                                defaultValue={g.away_score ?? ""}
                            />
                            <button>Enregistrer le score</button>
                        </form>
                        {g.home_score === null &&
                            ["home", "away"].map((side) => (
                                <button
                                    key={side}
                                    onClick={() => {
                                        if (confirm("Valider le forfait 0–3 ?"))
                                            router.post(
                                                base +
                                                    "/matchs/" +
                                                    g.id +
                                                    "/forfait",
                                                { side },
                                            );
                                    }}
                                >
                                    Forfait{" "}
                                    {name(
                                        side === "home"
                                            ? g.home_team_id
                                            : g.away_team_id,
                                    )}
                                </button>
                            ))}
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                const d = new FormData(e.currentTarget);
                                router.post(
                                    base + "/matchs/" + g.id + "/buteurs",
                                    {
                                        player_id: String(d.get("player")),
                                        minute: String(d.get("minute")),
                                    },
                                    { preserveScroll: true },
                                );
                            }}
                        >
                            <select required name="player" aria-label="Buteur">
                                <option value="">Buteur</option>
                                {teams
                                    .filter((t) =>
                                        [
                                            g.home_team_id,
                                            g.away_team_id,
                                        ].includes(t.id),
                                    )
                                    .flatMap((t) =>
                                        t.players.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {t.name} · {p.first_name}{" "}
                                                {p.last_name}
                                            </option>
                                        )),
                                    )}
                            </select>
                            <input
                                name="minute"
                                type="number"
                                placeholder="Minute"
                                min="0"
                            />
                            <button>Attribuer le but</button>
                            {errors.goals}
                        </form>
                        {goals
                            .filter((goal) => goal.game_id === g.id)
                            .map((goal) => (
                                <p key={goal.id}>
                                    {goal.first_name} {goal.last_name} ·{" "}
                                    {goal.minute} min{" "}
                                    <button
                                        onClick={() =>
                                            router.delete(
                                                base + "/buts/" + goal.id,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Retirer le but
                                    </button>
                                </p>
                            ))}
                    </article>
                ))}
            </section>
            <section>
                <h2>Historique des scores</h2>
                {history.map((h) => (
                    <p key={h.id}>
                        Match {h.game_id} · {h.home_score} – {h.away_score} ·{" "}
                        {h.created_at}
                    </p>
                ))}
                <h2>Imprévus</h2>
                <form
                    className="settings"
                    onSubmit={(e) => {
                        e.preventDefault();
                        const d = new FormData(e.currentTarget);
                        router.post(
                            base + "/imprevus",
                            Object.fromEntries(
                                Array.from(d.entries(), ([k, v]) => [
                                    k,
                                    String(v),
                                ]),
                            ),
                            { preserveScroll: true },
                        );
                    }}
                >
                    <label>
                        Type d’imprévu
                        <select name="kind">
                            <option value="retard">Retard terrain</option>
                            <option value="indisponible">
                                Terrain indisponible
                            </option>
                            <option value="report">Report de match</option>
                        </select>
                    </label>
                    <label>
                        Horaire de départ du décalage
                        <input type="datetime-local" required name="from" />
                    </label>
                    <label>
                        Décalage en minutes
                        <input
                            type="number"
                            min="1"
                            defaultValue="15"
                            name="minutes"
                        />
                    </label>
                    <label>
                        Terrain
                        <input
                            type="number"
                            min="1"
                            name="field"
                            defaultValue="1"
                        />
                    </label>
                    <label>
                        Match à reporter
                        <select name="game_id">
                            <option value="">Sélectionner pour un report individuel</option>
                            {games.filter(g=>g.home_score===null).map((g) => (
                                <option key={g.id} value={g.id}>
                                    {name(g.home_team_id)} /{" "}
                                    {name(g.away_team_id)}
                                </option>
                            ))}
                        </select>
                    </label>
                    <button>Proposer un calendrier</button>
                </form>
                {Object.entries(errors).filter(([k])=>["delay","kind","field","from","minutes","game_id"].includes(k)).map(([k,v])=><p role="alert" key={k}>{v}</p>)}
                {plan.length > 0 && (
                    <article>
                        {plan.map((p) => (
                            <p key={p.id}>
                                {name(games.find(g=>g.id===p.id)?.home_team_id ?? 0)} / {name(games.find(g=>g.id===p.id)?.away_team_id ?? 0)} · {games.find(g=>g.id===p.id)?.starts_at} → {p.starts_at} · Terrain {p.field}
                            </p>
                        ))}
                        <button
                            onClick={() =>
                                router.post(base + "/imprevus/valider")
                            }
                        >
                            Valider les changements
                        </button>
                    </article>
                )}
            </section>
        </main>
    );
}
