import {Head,Link} from '@inertiajs/react';
import {useState} from 'react';
import TournamentMark from '@/Components/TournamentMark';
const checks=[
 ['Créer la Coupe des Quais','Ouvrez le formulaire prérempli puis validez. Il prévoit 4 équipes, 2 poules, 2 terrains, des matchs de 12 minutes et 3 minutes de pause.'],
 ['Inscrire les quatre équipes','Ajoutez Docks, Rive Sud, Arsenal et Écluse. Pour Docks, saisissez 3 000 centimes attendus et 1 000 versés. Le solde doit être de 20 €. Conservez le code coach de Docks.'],
 ['Tester le vestiaire','Dans une fenêtre privée, ouvrez l’espace coach avec ce code et ajoutez un joueur fictif. Vérifiez que vous voyez uniquement l’effectif de Docks.'],
 ['Donner le coup d’envoi','Depuis le tournoi, tirez les poules et planifiez. Deux matchs de poule doivent apparaître, sur deux terrains distincts.'],
 ['Décaler un terrain','Avant de saisir les scores, proposez 15 minutes de retard sur le terrain 1 à partir du début du tournoi. Vérifiez les rencontres proposées, validez, puis consultez le calendrier public.'],
 ['Aller jusqu’à la finale','Saisissez 2–1 et 0–0 en poules. Avec le barème 4/2/1, les points sont 4 et 1 dans la première poule, 2 et 2 dans la seconde. Générez les demi-finales, donnez un vainqueur à chacune, puis jouez la finale.'],
 ['Passer côté tribune','Depuis l’annuaire, ouvrez la Coupe des Quais. Vérifiez le dernier score, activez l’écran géant et téléchargez le PDF des résultats.']
];
export default function Trial(){
 const [checked,setChecked]=useState<number[]>(()=>{try{const saved=JSON.parse(localStorage.getItem('cup-checks')||'[]');return Array.isArray(saved)?saved:[]}catch{return []}});
 function toggle(i:number){const next=checked.includes(i)?checked.filter(k=>k!==i):[...checked,i];setChecked(next);try{localStorage.setItem('cup-checks',JSON.stringify(next))}catch{}}
 return <main className="sports clubhouse trial"><Head title="Fiche d’essai · Coupe des Quais"/><header><Link href="/"><TournamentMark/></Link><Link href="/">← Accueil</Link></header><section><small>FICHE D’ESSAI　/　FUTSAL</small><h1>Coupe des Quais</h1><p>Un tournoi fictif à organiser de la première inscription à la finale. Cochez chaque étape après l’avoir vérifiée.</p><div className="actions"><Link className="primary" href="/dashboard?essai=quais#settings">Ouvrir le formulaire prérempli ↗</Link><button onClick={()=>window.print()}>Imprimer la fiche</button></div><p>Utilisez votre compte organisateur. Pour une première inscription, revenez ensuite sur cette fiche et ouvrez le formulaire.</p></section><section><small>{checked.length} / {checks.length} ÉTAPES VÉRIFIÉES</small><h2>Feuille de match</h2>{checks.map(([title,text],i)=><article key={title}><label><input type="checkbox" checked={checked.includes(i)} onChange={()=>toggle(i)}/> {title}</label><p>{text}</p></article>)}</section>
 </main>;
}
