<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEtudiantTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'code_etudiant' => [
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
            'classe' => [
                'type'       => 'VARCHAR',
                'constraint' => 5,
                'null'       => true,
            ],
            'id_semestre' => [
                'type' => 'INT',
                'null' => false,
            ],
        ]);

        $this->forge->addKey('code_etudiant', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addForeignKey('id_semestre', 'semestre', 'id_semestre', 'CASCADE', 'CASCADE');
        $this->forge->createTable('etudiant');
    }

    public function down()
    {
        $this->forge->dropTable('etudiant', true);
    }
}