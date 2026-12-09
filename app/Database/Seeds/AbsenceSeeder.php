<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AbsenceSeeder extends Seeder
{
    public function run()
    {
        // [id_ds, code_etudiant, absenceJustifie (1 = justifiée), mail_envoye]
        // mail_envoye = 1 : convocation déjà envoyée (uniquement pour des justifiés)
        $absences = [
            [1, 'ma000001', 0, 0],
            [1, 'db000002', 1, 1],
            [2, 'cc000003', 0, 0],
            [2, 'rs000004', 1, 1],
            [3, 'ee000005', 1, 0],
            [3, 'tg000006', 0, 0],
            [4, 'ms000007', 0, 0],
            [4, 'ph000008', 1, 0],
            [5, 'li000009', 0, 0],
            [6, 'cj000010', 1, 0],
            [7, 'ma000001', 1, 1],
            [7, 'cc000003', 1, 0],
        ];

        $data = [];
        foreach ($absences as [$idDs, $code, $justifie, $mail]) {
            $data[] = [
                'id_ds'           => $idDs,
                'code_etudiant'   => $code,
                'absenceJustifie' => $justifie,
                'mail_envoye'     => $mail,
            ];
        }

        $this->db->table('absence')->insertBatch($data);
    }
}
