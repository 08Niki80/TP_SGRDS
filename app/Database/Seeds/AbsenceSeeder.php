<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AbsenceSeeder extends Seeder
{
    public function run()
    {
        $absences = [
            [1, 'ma000001', false, false],
            [1, 'db000002', true, true],
            [2, 'cc000003', false, false],
            [2, 'rs000004', true, true],
            [3, 'ee000005', true, false],
            [3, 'tg000006', false, false],
            [4, 'ms000007', false, false],
            [4, 'ph000008', true, false],
            [5, 'li000009', false, false],
            [6, 'cj000010', true, false],
            [7, 'ma000001', true, true],
            [7, 'cc000003', true, false],
        ];

        $data = [];
        foreach ($absences as [$idDs, $code, $justifie, $mail]) {
            $data[] = [
                'id_ds'           => $idDs,
                'code_etudiant'   => $code,
                'absence_justifie' => $justifie,
                'mail_envoye'     => $mail,
            ];
        }

        $this->db->table('absence')->insertBatch($data);
    }
}
