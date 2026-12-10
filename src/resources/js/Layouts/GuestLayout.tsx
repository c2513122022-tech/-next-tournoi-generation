import TournamentMark from '@/Components/TournamentMark';
import {Link} from '@inertiajs/react';
import {PropsWithChildren} from 'react';
export default function Guest({children}:PropsWithChildren) {
    return <main className="sports"><header><Link href="/"><TournamentMark/></Link><Link href="/">← Annuaire</Link></header><section className="auth-panel"><small>(01) ESPACE ORGANISATEUR</small>{children}<p><Link href="/register">Créer un compte</Link> · <Link href="/login">Se connecter</Link></p></section></main>;
}
