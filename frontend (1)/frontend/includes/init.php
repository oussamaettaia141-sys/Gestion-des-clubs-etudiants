<?php
// Si le dossier du projet a un autre nom, change seulement cette ligne
define('BASE', '/Gestion-des-clubs-etudiants/frontend/');
define('INC', __DIR__ . '/');

$categories = ['Technique & IT','Génie & Industrie','Entrepreneuriat','Culture & Art','Sport'];

// Clubs : [code, nom, logo, catégorie, description, email du compte]
$clubs = [
 ['AEI','AEI ENSAJ','aei.png','Entrepreneuriat',"Association des Étudiants Ingénieurs : coordination générale et vie étudiante à l'ENSAJ.",'bureau@aei.ucd.ac.ma'],
 ['APP','APP','app.jpg','Technique & IT','Projets scientifiques, physique appliquée, recherche et initiatives techniques.','app@etu.ucd.ac.ma'],
 ['CIVIL','Civil','civil.jpg','Génie & Industrie','Génie civil, ouvrages, modélisation et visites de chantiers.','civil@etu.ucd.ac.ma'],
 ['ENACTUS','Enactus','enactus.jpg','Entrepreneuriat','Entrepreneuriat social et projets durables portés par les étudiants.','enactus@etu.ucd.ac.ma'],
 ['FORUM','Forum','forum.jpg','Entrepreneuriat','Rencontres étudiants-entreprises, stages et forum annuel de recrutement.','forum@etu.ucd.ac.ma'],
 ['HACK','Hackademy','hackademy.jpg','Technique & IT',"Développement logiciel, sécurité informatique, ateliers pratiques et hackathons à l'ENSAJ.",'hackademy@etu.ucd.ac.ma'],
 ['IND','Indensaj','indensaj.jpg','Génie & Industrie','Génie industriel, innovation et projets d\'ingénierie.','indensaj@etu.ucd.ac.ma'],
 ['OLY','Olympics','olympics.jpg','Sport','Compétitions sportives, tournois et esprit d\'équipe.','olympics@etu.ucd.ac.ma'],
 ['SHIP','Ship','ship.jpg','Culture & Art','Culture maritime, logistique et projets de navigation.','ship@etu.ucd.ac.ma'],
 ['TAK','Takafan','takafan.jpg','Culture & Art','Là où la culture rencontre l\'art : expositions et rencontres.','takafan@etu.ucd.ac.ma'],
 ['TGD','TGD','tgd.jpg','Culture & Art','The Great Debaters : éloquence, débat et art oratoire.','tgd@etu.ucd.ac.ma'],
];

// Événements : [titre, club, date et lieu, statut, capacité, inscrits]
$evenements = [
 ['Session pratique : Architecture Web & Sécurité','Hackademy','14 Déc. 2026 • 14h30 • Amphi B','ACCEPTE',60,40],
 ["Rencontre d'éloquence & débat public",'TGD','17 Déc. 2026 • 16h00 • Salle de conférences','ACCEPTE',80,35],
 ['Atelier Git & Environnements locaux','Hackademy','20 Déc. 2026 • 10h00 • Salle TP 02','ACCEPTE',30,30],
 ["Hackathon d'hiver ENSAJ",'Hackademy','27 Déc. 2026 • 09h00 • Bloc Informatique','EN_ATTENTE',100,0],
 ['Table ronde carrières & stages PFE','Forum','29 Déc. 2026 • 15h00 • Amphi C','EN_ATTENTE',120,0],
];

$utilisateurs = [
 ['Direction AEI ENSAJ','admin@aei.ucd.ac.ma','Administrateur AEI','ACTIF'],
 ['Sara Bennani','sara.bennani@etu.ucd.ac.ma','Etudiant','ACTIF'],
 ['Yassine El Mansouri','yassine.mansouri@etu.ucd.ac.ma','Etudiant','ACTIF'],
 ['Hajar Alaoui','hajar.alaoui@etu.ucd.ac.ma','Etudiant','ACTIF'],
 ['Karim Berrada','karim.inactif@etu.ucd.ac.ma','Etudiant','INACTIF'],
 ['Bureau Hackademy','hackademy@etu.ucd.ac.ma','Compte Club','ACTIF'],
];

function logo($f){ return BASE . 'assets/img/logos/' . $f; }
function st($s){ return "<span class='st st-$s'>[$s]</span>"; }
function tab($url,$label,$n,$on){
  echo "<a class='" . ($on ? 'on' : '') . "' href='$url'><span>$label</span><span>" . ($n === null ? '→' : "[$n]") . "</span></a>";
}
