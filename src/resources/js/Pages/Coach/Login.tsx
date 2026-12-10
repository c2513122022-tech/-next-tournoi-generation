import { Link, useForm } from "@inertiajs/react";
export default function Login() {
    const form = useForm({ code: "" });
    return (
        <main className="sports">
            <header>
                <Link href="/">← Annuaire</Link>
            </header>
            <section>
                <small>(01) ENCADREMENT</small>
                <h1>Espace coach</h1>
                <form
                    className="search"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post("/coach");
                    }}
                >
                    <label>
                        Code individuel
                        <input
                            required
                            type="password"
                            value={form.data.code}
                            onChange={(e) =>
                                form.setData("code", e.target.value)
                            }
                        />
                        {form.errors.code}
                    </label>
                    <button>Accéder à mon équipe</button>
                </form>
            </section>
        </main>
    );
}
