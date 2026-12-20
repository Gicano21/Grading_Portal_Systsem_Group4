<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RegistrarsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'registrar_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'first_name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'last_name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'middle_name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
            ],
            'extension' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
                'null' => true,
            ],
            'gender' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
            ],
            'age' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'email' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
        ]);
        $this->forge->addKey('registrar_id', true);
        $this->forge->createTable('registrars');
    }

    public function down()
    {
        $this->forge->dropTable('registrars');
    }
}
