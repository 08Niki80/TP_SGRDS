<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTypesEnum extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TYPE type_exam AS ENUM ('MACHINE', 'ORAL', 'PAPIER')");
        $this->db->query("CREATE TYPE etat AS ENUM ('PREVU', 'REFUSE', 'TERMINE', 'EN ATTENTE')");
    }

    public function down()
    {
        $this->db->query("DROP TYPE IF EXISTS etat");
        $this->db->query("DROP TYPE IF EXISTS type_exam");
    }
}