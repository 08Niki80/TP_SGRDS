<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // --- Données de référence (initData.sql) ---
        $this->call('SemestreSeeder');
        $this->call('RessourceSeeder');
        $this->call('EnseignantSeeder');
        $this->call('EtudiantSeeder');
        $this->call('EnseignantRessourceSeeder');

        // --- Données de test (initTest_v2.sql) ---
        // Ordre imposé par les clés étrangères :
        // rattrapage -> ds -> absence -> rattrapants
        $this->call('RattrapageSeeder');
        $this->call('DsSeeder');
        $this->call('AbsenceSeeder');
        $this->call('RattrapantsSeeder');
    }
}
