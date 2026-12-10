<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AjoutCommentaireDs extends Migration
{
	public function up()
	{
		// commentaire facultatif laissé par l'enseignant quand il refuse le rattrapage
		$this->forge->addColumn('ds', [
			'commentaire' => [
				'type'       => 'VARCHAR',
				'constraint' => 500,
				'null'       => true,
			],
		]);
	}

	public function down()
	{
		$this->forge->dropColumn('ds', 'commentaire');
	}
}
