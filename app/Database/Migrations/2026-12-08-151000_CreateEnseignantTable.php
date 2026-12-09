<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEnseignantTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'code_enseignant' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => false,
            ],
            'nom' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'prenom' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'password' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'fonction' => [
                'type'       => 'VARCHAR',
                'constraint' => 3,
                'null'       => false,
            ],
            'reset_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'reset_expires' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('code_enseignant', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('enseignant');

        $this->db->query("ALTER TABLE enseignant ADD CONSTRAINT chk_enseignant_fonction CHECK (fonction IN ('ENS', 'DE'))");
    }

    public function down()
    {
        $this->forge->dropTable('enseignant', true);
    }
}