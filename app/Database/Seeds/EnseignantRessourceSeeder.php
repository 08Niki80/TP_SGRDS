<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EnseignantRessourceSeeder extends Seeder
{
    public function run()
    {
        $liens = [
            ['lp000001', 'R1.01'],
            ['bh000002', 'R1.02'],
            ['za000003', 'R1.03'],
            ['bj000004', 'R1.04'],
            ['bh000002', 'R1.05'],
            ['lb000005', 'R1.06'],
            ['gq000006', 'R1.07'],
            ['lq000007', 'R1.08'],
            ['lq000007', 'R1.09'],
            ['nl000008', 'R1.11'],

            ['lp000001', 'R2.01'],
            ['lp000001', 'R2.02'],
            ['lp000001', 'R2.03'],
            ['lb000005', 'R2.04'],
            ['lb000005', 'R2.05'],
            ['lb000005', 'R2.07'],
            ['gq000006', 'R2.09'],
            ['lq000007', 'R2.10'],
            ['lq000007', 'R2.11'],
        ];

        $data = [];
        foreach ($liens as [$ens, $res]) {
            $data[] = ['code_enseignant' => $ens, 'code_ressource' => $res];
        }

        $this->db->table('enseignant_ressource')->insertBatch($data);
    }
}
