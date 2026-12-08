<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RattrapantsSeeder extends Seeder
{
    public function run()
    {
        // Convocations : uniquement des absents justifiés
        // [id_ds, codeEtudiant, mail_envoye]
        $convocations = [
            [1, 'db000002', 1],
            [7, 'ma000001', 1],
            [7, 'cc000003', 0],
            [2, 'rs000004', 1],
        ];

        $data = [];
        foreach ($convocations as [$idDs, $etudiant, $mail]) {
            $data[] = ['id_ds' => $idDs, 'codeEtudiant' => $etudiant, 'mail_envoye' => $mail];
        }

        $this->db->table('rattrapants')->insertBatch($data);
    }
}
