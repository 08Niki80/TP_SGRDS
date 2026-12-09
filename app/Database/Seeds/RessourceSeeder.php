<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RessourceSeeder extends Seeder
{
    public function run()
    {
        $ressources = [
            'R1.01' => 'Initiation au developpement',
            'R1.02' => 'Developpement interfaces Web',
            'R1.03' => 'Introduction Architecture',
            'R1.04' => 'Introduction Systeme',
            'R1.05' => 'Introduction Base de donnees',
            'R1.06' => 'Mathematiques discretes',
            'R1.07' => 'Outils mathematiques fondamentaux',
            'R1.08' => 'Gestion de projet et des organisations',
            'R1.09' => 'Economie durable et numerique',
            'R1.10' => 'Anglais Technique',
            'R1.11' => 'Bases de la communication',
            'R1.12' => 'Projet Professionnel et Personnel',
            'R2.01' => 'Developpement oriente objets',
            'R2.02' => 'Developpement d applications avec IHM',
            'R2.03' => 'Qualite de developpement',
            'R2.04' => 'Communication et fonctionnement bas niveau',
            'R2.05' => 'Introduction aux services reseaux',
            'R2.06' => 'Exploitation d une base de donnees',
            'R2.07' => 'Graphes',
            'R2.08' => 'Outils numeriques pour les statistiques',
            'R2.09' => 'Methodes Numeriques',
            'R2.10' => 'Gestion de projet et des organisations',
            'R2.11' => 'Droit',
            'R2.12' => 'Anglais dentreprise',
            'R2.13' => 'Communication Technique',
            'R2.14' => 'Projet Professionnel et Personnel',
            'R3.01' => 'Developpement WEB',
            'R3.02' => 'Developpement Efficace',
            'R3.03' => 'Analyse',
            'R3.04' => 'Qualite de developpement 3',
            'R3.05' => 'Programmation Systeme',
            'R3.06' => 'Architecture des reseaux',
            'R3.07' => 'SQL dans un langage de programmation',
            'R3.08' => 'Probabilites',
            'R3.09' => 'Cryptographie et securite',
            'R3.10' => 'Management des systemes dinformation',
            'R3.11' => 'Droits des contrats et du numerique',
            'R3.12' => 'Anglais 3',
            'R3.13' => 'Communication professionnelle',
            'R3.14' => 'PPP 3',
            'R4.01' => 'Architecture logicielle',
            'R4.02' => 'Qualite de developpement 4',
            'R4.03' => 'Qualite et au dela du relationnel',
            'R4.04' => 'Methodes d optimisation',
            'R4.05' => 'Anglais 4',
            'R4.06' => 'Communication interne',
            'R4.07' => 'PPP 4',
            'R4.08' => 'Virtualisation',
            'R4.09' => 'Management avance des Systemes dinformation',
            'R4.10' => 'Complement web',
            'R4.11' => 'Developpement mobile',
            'R4.12' => 'Automates',
            'R5.01' => 'Initiation au management dune equipe de projet informatique',
            'R5.02' => 'Projet Personnel et Professionnel',
            'R5.03' => 'Politique de communication',
            'R5.04' => 'Qualite algorithmique',
            'R5.05' => 'Programmation avancee',
            'R5.06' => 'Programmation multimedia',
            'R5.07' => 'Automatisation de la chaine de production',
            'R5.08' => 'Qualite de developpement',
            'R5.09' => 'Virtualisation avancee',
            'R5.10' => 'Nouveaux paradigmes de base de donnees',
            'R5.11' => 'Methodes d optimisation pour laide a la decision',
            'R5.12' => 'Modelisations mathematiques',
            'R5.13' => 'Economie durable et numerique',
            'R5.14' => 'Anglais',
            'R6.01' => 'Initiation a lentrepreneuriat',
            'R6.02' => 'Droit du numerique et de la propriete intellectuelle',
            'R6.03' => 'Communication organisation et diffusion de linformation',
            'R6.04' => 'Projet Personnel et Professionnel',
            'R6.05' => 'Developpement avance',
            'R6.06' => 'Maintenance applicative',
        ];

        $data = [];
        foreach ($ressources as $code => $nom) {
            $data[] = ['code_ressource' => $code, 'nom_ressource' => $nom];
        }

        $this->db->table('ressource')->insertBatch($data);
    }
}
