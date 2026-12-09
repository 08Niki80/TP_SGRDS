<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEnseignantRessourceTable extends Migration
{
	public function up()
	{
		$this->forge->addField([
			'code_enseignant' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => false,
			],
			'code_ressource' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => false,
			],
		]);

		$this->forge->addKey(['code_enseignant', 'code_ressource'], true);
		$this->forge->addForeignKey('code_enseignant', 'enseignant', 'code_enseignant', 'CASCADE', 'CASCADE');
		$this->forge->addForeignKey('code_ressource', 'ressource', 'code_ressource', 'CASCADE', 'CASCADE');
		$this->forge->createTable('enseignant_ressource');
	}

	public function down()
	{
		$this->forge->dropTable('enseignant_ressource', true);
	}
}