<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EnseignantSeeder extends Seeder
{
	public function run()
	{
		// Mot de passe de test pour tous les comptes : pass123 
		$hash = password_hash('pass123', PASSWORD_DEFAULT);

		$enseignants = [
			['de000000', 'Admin',      'De',         'DE'],
			['lp000001', 'Le Pivert',  'Phillipe',   'ENS'],
			['bh000002', 'Boukachour', 'Hadhoum',    'ENS'],
			['za000003', 'Zahour',     'Abderrazak', 'ENS'],
			['bj000004', 'Boukachour', 'Jaouad',     'ENS'],
			['lb000005', 'Legrix',     'Bruno',      'ENS'],
			['gq000006', 'Griette',    'Quentin',    'ENS'],
			['lq000007', 'Laffeach',   'Quentin',    'ENS'],
			['nl000008', 'Nivet',      'Laurence',   'ENS'],
			['ll240582', 'Leprevost',   'Lucas',     'ENS'],
		];

		foreach ($enseignants as [$code, $nom, $prenom, $fonction]) 
		{
            $identifiantEmail = strtolower(
                str_replace('é', 'e', $prenom . '.' . $nom)
            );

			$data[] = [
				'code_enseignant'     => $code,
				'nom'      => $nom,
				'prenom'   => $prenom,
				'email'    => $identifiantEmail. '@etu.univ-lehavre.fr',
				'fonction' => $fonction,
				'password' => $hash,
			];
		}

		$this->db->table('enseignant')->insertBatch($data);
	}
}
