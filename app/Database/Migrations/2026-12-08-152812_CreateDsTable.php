<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDsTable extends Migration
{
	public function up()
	{
		$this->forge->addField([
			'id_ds' => [
				'type' => 'SERIAL',
			],
			'date_ds' => [
				'type' => 'DATE',
				'null' => false,
			],
			'heure_debut' => [
				'type' => 'TIME',
				'null' => false,
			],
			'duree_minutes' => [
				'type' => 'INT',
				'null' => false,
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
			'id_semestre' => [
				'type' => 'INT',
				'null' => false,
			],
			'code_ressource' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => false,
			],
			'code_enseignant' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => false,
			],
			'id_rattrapage' => [
				'type' => 'INT',
				'null' => true,
			],
		]);

		$this->forge->addKey('id_ds', true);
		$this->forge->addForeignKey('id_semestre', 'semestre', 'id_semestre', 'CASCADE', 'CASCADE');
		$this->forge->addForeignKey('code_ressource', 'ressource', 'code_ressource', 'CASCADE', 'CASCADE');
		$this->forge->addForeignKey('code_enseignant', 'enseignant', 'code_enseignant', 'CASCADE', 'CASCADE');

		// on met set null car annuler un rattrapage ne supprime pas le ds d'origine
		$this->forge->addForeignKey('id_rattrapage', 'rattrapage', 'id_rattrapage', 'CASCADE', 'SET NULL');
		$this->forge->createTable('ds');
	}

	public function down()
	{
		$this->forge->dropTable('ds', true);
	}
}