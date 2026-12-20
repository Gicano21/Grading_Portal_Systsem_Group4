<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandUsernameLength extends Migration
{
    public function up()
    {
        if (strtolower((string) $this->db->DBDriver) === 'sqlite3') {
            return;
        }

        $this->forge->modifyColumn(setting('Auth.tables')['users'], [
            'username' => [
                'name' => 'username',
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        if (strtolower((string) $this->db->DBDriver) === 'sqlite3') {
            return;
        }

        $this->forge->modifyColumn(setting('Auth.tables')['users'], [
            'username' => [
                'name' => 'username',
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
            ],
        ]);
    }
}
