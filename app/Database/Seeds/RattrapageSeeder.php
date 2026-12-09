<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RattrapageSeeder extends Seeder
{
    public function run()
    {
        $data = [
            // regroupe les DS 1 et 7 (S1, lp000001), à venir
            [
                'id_rattrapage'   => 1,
                'id_semestre'     => 1,
                'code_enseignant'  => 'lp000001',
                'date_rattrapage' => '2026-12-15',
                'heure_debut'     => '14:00',
                'duree_minutes'   => 120,
                'salle'           => 'S101',
                'type_exam'       => 'PAPIER',
                'etat'            => 'PREVU',
            ],
            // DS 2 (S1, bh000002), oral rattrapé en papier, déjà passé
            [
                'id_rattrapage'   => 2,
                'id_semestre'     => 1,
                'code_enseignant'  => 'bh000002',
                'date_rattrapage' => '2025-11-05',
                'heure_debut'     => '10:00',
                'duree_minutes'   => 90,
                'salle'           => 'S102',
                'type_exam'       => 'PAPIER',
                'etat'            => 'TERMINE',
            ],
        ];

        $this->db->table('rattrapage')->insertBatch($data);

        $this->db->query("SELECT setval(pg_get_serial_sequence('rattrapage', 'id_rattrapage'), (SELECT MAX(id_rattrapage) FROM rattrapage))");
    }
}
