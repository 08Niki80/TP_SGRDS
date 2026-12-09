<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSemestreTable extends Migration
{
	public function up()
	{
		$this->forge->addField([
			'id_semestre' => [
				'type' => 'SERIAL',
			],
			'code_semestre' => [
				'type'       => 'VARCHAR',
				'constraint' => 2,
				'null'       => false,
			],
			'annee' => [
				'type'       => 'VARCHAR',
				'constraint' => 15,
				'null'       => false,
			],
		]);

		$this->forge->addKey('id_semestre', true);
		$this->forge->addUniqueKey(['code_semestre', 'annee']);
		$this->forge->createTable('semestre');
	}

	public function down()
	{
		$this->forge->dropTable('semestre', true);
	}
}