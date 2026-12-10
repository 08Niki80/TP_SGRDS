<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EtudiantSeeder extends Seeder
{
    public function run()
    {
        $etudiants = [
            // Semestre 1
            ['ma000001', 'Martin',      'Alice',     'A1', 1],
            ['db000002', 'Dufour',      'Bob',       'A1', 1],
            ['cc000003', 'Clement',     'Claire',    'B1', 1],
            ['rs000004', 'Rousseau',    'Samuel',    'B1', 1],
            ['ee000005', 'Evans',       'Eva',       'C1', 1],
            ['tg000006', 'Tanguy',      'Guillaume', 'C2', 1],
            ['ms000007', 'Moreau',      'Sophie',    'B2', 1],
            ['ph000008', 'Petit',       'Hugo',      'A2', 1],
            ['li000009', 'Leroy',       'Isabelle',  'B2', 1],
            ['cj000010', 'Carpentier',  'Julien',    'A2', 1],
			['dl240416', 'Descourtis',      'Laurent',     'B2', 1],
			['gm240001', 'Garnier',     'Maelle',  'A1', 1],
            ['bn240002', 'Bernier',     'Nolan',   'B1', 1],
            ['fi240003', 'Faure',       'Ines',    'C1', 1],
            ['ll240004', 'Legrand',     'Lucas',   'C2', 1],
            ['cj240005', 'Chevalier',  'Jade',    'B2', 1],
            ['gl240006', 'Gauthier',    'Leo',     'A2', 1],
            ['rm240007', 'Roche',       'Manon',   'A1', 1],
            ['an240008', 'Andre',       'Nathan',  'B1', 1],
            ['fl240009', 'Francois',    'Lina',    'C1', 1],
            ['mt240010', 'Mercier',     'Tom',     'C2', 1],
            ['bm240011', 'Blanc',       'Mila',    'B2', 1],
            ['gn240012', 'Guerin',      'Noe',     'A2' ,1],
            ['me240013', 'Moulin',      'Emma',    'A1', 1],
			

            // Semestre 3
            ['dl000011', 'Delacroix',   'Laura',     'E1', 3],
            ['vt000012', 'Vuitton',     'Thomas',    'E1', 3],
            ['mn000013', 'Morel',       'Nina',      'F1', 3],
            ['cb000014', 'Carre',       'Benoit',    'F2', 3],
            ['jr000015', 'Jacquet',     'Raphael',   'G1', 3],
            ['sb000016', 'Sorel',       'Baptiste',  'G2', 3],
            ['lc000017', 'Lemoine',     'Clara',     'E2', 3],
            ['md000018', 'Martel',      'David',     'F2', 3],
            ['hp000019', 'Hubert',      'Paul',      'G2', 3],
            ['nf000020', 'Nicolas',     'Fanny',     'E2', 3],

            // Semestre 5
            ['kr000021', 'Klein',       'Raphael',   'K1', 5],
            ['ls000022', 'Leroux',      'Sophie',    'K2', 5],
            ['mb000023', 'Moreau',      'Bastien',   'L1', 5],
            ['cd000024', 'Charpentier', 'Delphine',  'L2', 5],
            ['nf000025', 'Neymar',      'Florence',  'K1', 5],
            ['gr000026', 'Gros',        'Romain',    'L1', 5],
            ['vl000027', 'Valentin',    'Lise',      'K2', 5],
            ['jm000028', 'Jacques',     'Maxime',    'L2', 5],
            ['pa000029', 'Petit',       'Aurélie',   'L2', 5],
            ['bc000030', 'Bernard',     'Claire',    'K2', 5],
        ];

        $data = [];

        foreach ($etudiants as [$code, $nom, $prenom, $classe, $semestre]) 
		{
            $identifiantEmail = strtolower(
                str_replace('é', 'e', $prenom . '.' . $nom)
            );

            $data[] = [
                'code_etudiant' => $code,
                'nom'           => $nom,
                'prenom'        => $prenom,
                'email'         => $identifiantEmail . '@etu.univ-lehavre.fr',
                'classe'        => $classe,
                'id_semestre'   => $semestre,
            ];
        }

        $this->db->table('etudiant')->insertBatch($data);
    }
}