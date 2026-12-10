<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateAbsenceTable extends Migration
{
	public function up()
	{
		$this->forge->addField([
			'id_ds' => [
				'type' => 'INT',
				'null' => false,
			],
			'code_etudiant' => [
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => false,
			],
			'absence_justifie' => [
				'type'    => 'boolean',
				'null'    => false,
			],
			'mail_envoye' => [
				'type'    => 'boolean',
				'null'    => false,
			],
		]);

		$this->forge->addKey(['id_ds', 'code_etudiant'], true);
		$this->forge->addForeignKey('id_ds', 'ds', 'id_ds', 'CASCADE', 'CASCADE');
		$this->forge->addForeignKey('code_etudiant', 'etudiant', 'code_etudiant', 'CASCADE', 'CASCADE');
		$this->forge->createTable('absence');

		$this->db->query("ALTER TABLE absence ALTER COLUMN absence_justifie SET DEFAULT false");
		$this->db->query("ALTER TABLE absence ALTER COLUMN mail_envoye SET DEFAULT false");
	}

	public function down()
	{
		$this->forge->dropTable('absence', true);
	}
}