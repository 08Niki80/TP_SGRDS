<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SemestreSeeder extends Seeder
{
    public function run()
    {
        $data = [];
        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $data[] = ['id_semestre' => $i, 'code_semestre' => 'S' . $i, 'annee' => '2025-2026'];
        }

        $this->db->table('semestre')->insertBatch($data);

        // Ids explicites => on resynchronise la séquence SERIAL
        $this->db->query("SELECT setval(pg_get_serial_sequence('semestre', 'id_semestre'), (SELECT MAX(id_semestre) FROM semestre))");
    }
}
