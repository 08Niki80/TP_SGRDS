<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRattrapageTable extends Migration
{
	public function up()
	{
		$this->forge->addField([
			'id_rattrapage' => [
				'type' => 'SERIAL',
			],
			'date_rattrapage' => [
				'type' => 'TIMESTAMP',
				'null' => false,
			],
			'heure_debut' => [
				'type' => 'TIME',
				'null' => true,
			],
			'duree_minutes' => [
				'type' => 'INT',
				'null' => false,
			],
			'salle' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => true,
			],
			'type_exam' => [
				'type' => 'type_exam',
				'null' => false,
			],
			'etat' => [
				'type'    => 'etat',
				'default' => 'EN ATTENTE',
				'null'    => false,
			],
			'date_creation' => [
				'type' => 'TIMESTAMP',
				'null' => false,
			],
			'id_semestre' => [
				'type' => 'INT',
				'null' => false,
			],
			'code_enseignant' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => false,
			],
		]);

		$this->forge->addKey('id_rattrapage', true);
		$this->forge->addForeignKey('id_semestre', 'semestre', 'id_semestre', 'CASCADE', 'CASCADE');
		$this->forge->addForeignKey('code_enseignant', 'enseignant', 'code_enseignant', 'CASCADE', 'CASCADE');
		$this->forge->createTable('rattrapage');
		
		$this->db->query("ALTER TABLE rattrapage ALTER COLUMN date_creation SET DEFAULT CURRENT_TIMESTAMP");
	}

	public function down()
	{
		$this->forge->dropTable('rattrapage', true);
	}
}