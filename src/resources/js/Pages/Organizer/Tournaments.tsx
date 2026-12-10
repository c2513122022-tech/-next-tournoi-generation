import { Head, Link, router, useForm } from "@inertiajs/react";
import { useState } from "react";

const initial = {
    name: "",
    location: "",
    starts_at: "",
    ends_at: "",
    team_count: "8",
    group_count: "2",
    fields_count: "2",
    match_minutes: "15",
    break_minutes: "5",
    win_points: "4",
    draw_points: "2",
    loss_points: "1",
    rules: "",
};
type Settings = typeof initial;
type Tournament = Settings & { id: number; final_settings?: Record<string, any> };
const labels: Record<keyof Settings, string> = {
    name: "Nom du tournoi",
    location: "Lieu",
    starts_at: "Début",
    ends_at: "Fin",
    team_count: "Équipes",
    group_count: "Poules",
    fields_count: "Terrains",
    match_minutes: "Durée du match (min)",
    break_minutes: "Pause (min)",
    win_points: "Points par victoire",
    draw_points: "Points par nul",
    loss_points: "Points par défaite",
    rules: "Règlement",
};

export default function Tournaments({
    tournaments,
}: {
    tournaments: Tournament[];
}) {
    const [finalSettings,setFinalSettings]=useState({qualified:2,format:"knockout",legs:"single",crossing:"ranking",nonqualified:"exit",bronze:false});
    const [editing, setEditing] = useState<number | null>(null);
    const [confirmation, setConfirmation] = useState("");
    const trial = new URLSearchParams(window.location.search).get("essai") === "quais";
    const form = useForm(trial ? {...initial, name:"Coupe des Quais", location:"Gymnase des Quais", starts_at:"2027-06-12T09:00", ends_at:"2027-06-12T13:00", team_count:"4", match_minutes:"12", break_minutes:"3"} : initial);
    function reset() {
        setEditing(null);
        form.reset();
        form.clearErrors();
    }
    function edit(t: Tournament) {
        const values = { ...initial };
        for (const key of Object.keys(initial) as (keyof Settings)[])
            values[key] = String(t[key] ?? "");
        for (const key of ["starts_at", "ends_at"] as const)
            values[key] = values[key].replace(" ", "T").slice(0, 16);
        form.clearErrors();
        form.setData(values);
        setEditing(t.id);
        if(t.final_settings) setFinalSettings({...finalSettings,...t.final_settings});
        document.getElementById("settings")?.scrollIntoView();
    }
    return (
        <main className="sports">
            <Head title="Mes tournois" />
            <header>
                <Link href="/">Annuaire ↗</Link>
                <Link href="/logout" method="post" as="button">
                    Déconnexion
                </Link>
            </header>
            <section id="my-list">
                <small>(01) ORGANISATION</small>
                <h1>Mes tournois</h1>
                {confirmation && <p role="status">{confirmation}</p>}
                {!tournaments.length && <p>Aucun tournoi enregistré sur ce compte. <a href="#settings"><u>Créer mon premier tournoi</u></a></p>}
                {tournaments.map((t) => (
                    <article key={t.id}>
                        <h2>
                            <Link href={"/tournois/" + t.id}>{t.name} ↗</Link>
                        </h2>
                        <p>
                            {t.location} · {t.starts_at.slice(0, 10)}
                        </p>
                        <button onClick={() => edit(t)}>Modifier</button>{" "}
                        <button
                            onClick={() => {
                                if (
                                    window.confirm(
                                        "Supprimer définitivement ce tournoi ?",
                                    )
                                )
                                    router.delete("/tournois/" + t.id, {
                                        onSuccess: reset,
                                    });
                            }}
                        >
                            Supprimer
                        </button>
                    </article>
                ))}
            </section>
            <section id="settings">
                <small>(02) PARAMÈTRES</small>
                <h2>{editing ? "Modifier le tournoi" : "Créer un tournoi"}</h2>
                {Object.keys(form.errors).length > 0 && <div role="alert" tabIndex={-1} id="tournament-errors" style={{borderLeft:"4px solid #a12020",padding:"1rem",background:"white",marginBottom:"1rem"}}>
                    <strong>Vérifie ces champs pour enregistrer le tournoi.</strong>
                    <ul>{Object.entries(form.errors).map(([field,message])=><li key={field}>{labels[field as keyof Settings]} — {message}</li>)}</ul>
                </div>}
                <form
                    className="settings"
                    onSubmit={(e) => {
                        e.preventDefault();
                        setConfirmation("");
                        const onError = () => requestAnimationFrame(() => document.getElementById("tournament-errors")?.focus());
                        form.transform(data=>({...data,final_settings:finalSettings}));
                        if (editing)
                            form.put("/tournois/" + editing, {
                                onSuccess: reset, onError,
                            });
                        else form.post("/tournois", { onError, onSuccess: () => {
                            setConfirmation("Tournoi créé : " + form.data.name);
                            reset();
                            document.getElementById("my-list")?.scrollIntoView();
                        } });
                    }}
                >
                    <fieldset><legend>Configuration prévisionnelle des phases finales</legend><label>Qualifiés par poule<input type="number" min="1" value={finalSettings.qualified} onChange={e=>setFinalSettings({...finalSettings,qualified:Number(e.target.value)})}/></label>{([['format','Format',[['knockout','Élimination directe'],['league','Championnat final']]],['legs','Rencontres',[['single','Match simple'],['double','Aller-retour']]],['crossing','Croisements',[['ranking','Classement'],['random','Tirage au sort'],['manual','Manuel']]],['nonqualified','Non-qualifiés',[['exit','Éliminés'],['consolation','Consolante'],['ranking','Classement']]]] as const).map(([key,label,opts])=><label key={key}>{label}<select value={finalSettings[key]} onChange={e=>setFinalSettings({...finalSettings,[key]:e.target.value})}>{opts.map(([v,l])=><option key={v} value={v}>{l}</option>)}</select></label>)}<label><input type="checkbox" checked={finalSettings.bronze} onChange={e=>setFinalSettings({...finalSettings,bronze:e.target.checked})}/> Petite finale</label></fieldset>
                    {(Object.keys(initial) as (keyof Settings)[]).map((key) => (
                        <label key={key}>
                            {labels[key]}
                            {key === "rules" ? (
                                <textarea
                                    value={form.data[key]}
                                    onChange={(e) =>
                                        form.setData(key, e.target.value)
                                    }
                                />
                            ) : (
                                <input
                                    required
                                    type={
                                        key.endsWith("_at")
                                            ? "datetime-local"
                                            : ["name", "location"].includes(key)
                                              ? "text"
                                              : "number"
                                    }
                                    value={form.data[key]}
                                    onChange={(e) =>
                                        form.setData(key, e.target.value)
                                    }
                                />
                            )}
                            <span>{form.errors[key]}</span>
                        </label>
                    ))}
                    <button disabled={form.processing}>
                        {editing ? "Enregistrer" : "Créer le tournoi"}
                    </button>
                    {editing && (
                        <button type="button" onClick={reset}>
                            Annuler
                        </button>
                    )}
                </form>
            </section>
        </main>
    );
}
