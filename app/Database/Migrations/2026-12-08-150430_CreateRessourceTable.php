<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRessourceTable extends Migration
{
	public function up()
	{
		$this->forge->addField([
			'code_ressource' => [
				'type'       => 'VARCHAR',
				'constraint' => 8,
				'null'       => false,
			],
			'nom_ressource' => [
				'type'       => 'VARCHAR',
				'constraint' => 100,
				'null'       => false,
			],
		]);

		$this->forge->addKey('code_ressource', true);
		$this->forge->createTable('ressource');
	}

	public function down()
	{
		$this->forge->dropTable('ressource', true);
	}
}