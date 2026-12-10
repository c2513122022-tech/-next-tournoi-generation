import { Link, router } from "@inertiajs/react";
export default function Accounts({
    accounts,
    tournaments,
}: {
    accounts: {
        id: number;
        name: string;
        email: string;
        suspended: boolean;
        role: string;
    }[];
    tournaments: { id: number; slug: string; name: string; location: string }[];
}) {
    return (
        <main className="sports">
            <header>
                <Link href="/">Annuaire</Link>
                <Link href="/logout" method="post" as="button">
                    Déconnexion
                </Link>
            </header>
            <section>
                <small>(01) PLATEFORME</small>
                <h1>Supervision</h1>
                <h2>Comptes</h2>
                {accounts.map((a) => (
                    <article key={a.id}>
                        <strong>{a.name}</strong> · {a.email} · {a.role}{" "}
                        {a.role === "organizer" && (
                            <button
                                onClick={() =>
                                    router.patch("/admin/comptes/" + a.id, {
                                        suspended: !a.suspended,
                                    })
                                }
                            >
                                {a.suspended ? "Réactiver" : "Suspendre"}
                            </button>
                        )}
                    </article>
                ))}
            </section>
            <section>
                <h2>Tournois</h2>
                {tournaments.map((t) => (
                    <article key={t.id}>
                        <Link href={"/public/" + t.slug}>
                            {t.name} · {t.location} ↗
                        </Link>
                    </article>
                ))}
            </section>
        </main>
    );
}
