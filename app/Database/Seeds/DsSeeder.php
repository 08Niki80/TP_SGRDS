<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DsSeeder extends Seeder
{
    public function run()
    {
        // [id_ds, date_ds, heure_debut, duree, type_exam, ressource, enseignant, etat, id_rattrapage]
        $ds = [
            [1, '2025-10-15', '09:00', 120, 'PAPIER',  'R1.01', 'lp000001', 'EN ATTENTE',       1],
            [2, '2025-10-20', '14:00',  90, 'ORAL',    'R1.02', 'bh000002', 'EN ATTENTE',         2],
            [3, '2026-01-10', '10:00', 180, 'PAPIER',  'R1.03', 'za000003', 'EN ATTENTE',          null],
            [4, '2026-01-15', '13:30',  60, 'ORAL',    'R1.04', 'bj000004', 'EN ATTENTE',      null],
            [5, '2026-05-05', '09:00', 150, 'PAPIER',  'R1.05', 'bh000002', 'EN ATTENTE', null],
            [6, '2026-05-10', '11:00', 120, 'ORAL',    'R1.06', 'lb000005', 'EN ATTENTE',      null],
            [7, '2026-11-20', '08:30',  90, 'MACHINE', 'R1.01', 'lp000001', 'EN ATTENTE',       1],
        ];

        $data = [];
        foreach ($ds as [$id, $date, $heure, $duree, $type, $ressource, $ens, $etat, $rattrapage]) {
            $data[] = [
                'id_ds'          => $id,
                'id_semestre'    => 1,
                'date_ds'        => $date,
                'heure_debut'    => $heure,
                'duree_minutes'  => $duree,
                'type_exam'      => $type,
                'code_ressource'  => $ressource,
                'code_enseignant' => $ens,
                'etat'           => $etat,
                'id_rattrapage'  => $rattrapage,
            ];
        }

        $this->db->table('ds')->insertBatch($data);

        $this->db->query("SELECT setval(pg_get_serial_sequence('ds', 'id_ds'), (SELECT MAX(id_ds) FROM ds))");
    }
}
