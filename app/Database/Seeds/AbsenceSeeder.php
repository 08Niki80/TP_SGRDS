<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AbsenceSeeder extends Seeder
{
    public function run()
    {
        // [id_ds, code étudiant, absenceJustifie (1 = justifiée)]
        $absences = [
            [1, 'ma000001', 0],
            [1, 'db000002', 1],
            [2, 'cc000003', 0],
            [2, 'rs000004', 1],
            [3, 'ee000005', 1],
            [3, 'tg000006', 0],
            [4, 'ms000007', 0],
            [4, 'ph000008', 1],
            [5, 'li000009', 0],
            [6, 'cj000010', 1],
            [7, 'ma000001', 1],
            [7, 'cc000003', 1],
        ];

        $data = [];
        foreach ($absences as [$idDs, $code, $justifie]) {
            $data[] = ['id_ds' => $idDs, 'code' => $code, 'absenceJustifie' => $justifie];
        }

        $this->db->table('absence')->insertBatch($data);
    }
}
