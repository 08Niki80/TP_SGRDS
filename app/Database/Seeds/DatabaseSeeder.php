<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
	public function run()
	{
		$this->call('SemestreSeeder');
		$this->call('RessourceSeeder');
		$this->call('EnseignantSeeder');
		$this->call('EtudiantSeeder');
		$this->call('EnseignantRessourceSeeder');

		// --- Données de test
		$this->call('RattrapageSeeder');
		$this->call('DsSeeder');
		$this->call('AbsenceSeeder');
	}
}
