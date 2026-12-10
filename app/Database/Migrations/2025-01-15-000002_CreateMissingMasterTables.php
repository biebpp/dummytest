<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMissingMasterTables extends Migration
{
    public function up()
    {
        $auditFields = [
            'createddate' => ['type' => 'TIMESTAMP', 'null' => true],
            'createdby'   => ['type' => 'INT', 'null' => true],
            'updateddate' => ['type' => 'TIMESTAMP', 'null' => true],
            'updatedby'   => ['type' => 'INT', 'null' => true],
        ];

        $tables = [
            'mssupplier' => [
                'suppliername' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'address'      => ['type' => 'TEXT', 'null' => true],
                'phone'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'email'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'filepath'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ],
            'mscategory' => [
                'categoryname' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'description'  => ['type' => 'TEXT', 'null' => true],
                'filepath'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ],
            'msproject' => [
                'projectname' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'description' => ['type' => 'TEXT', 'null' => true],
                'startdate'   => ['type' => 'DATE', 'null' => true],
                'enddate'     => ['type' => 'DATE', 'null' => true],
                'filepath'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ],
            'msdocument' => [
                'documentname' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'description'  => ['type' => 'TEXT', 'null' => true],
                'filepath'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ],
            'mscustomer' => [
                'customername' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'address'      => ['type' => 'TEXT', 'null' => true],
                'phone'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'email'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'filepath'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ],
        ];

        foreach ($tables as $tableName => $columns) {
            $this->forge->addField(array_merge(
                ['id' => ['type' => 'INT', 'auto_increment' => true]],
                $columns,
                $auditFields
            ));
            $this->forge->addKey('id', true);
            $this->forge->createTable($tableName, true);
        }
    }

    public function down()
    {
        foreach (['mssupplier', 'mscategory', 'msproject', 'msdocument', 'mscustomer'] as $tableName) {
            $this->forge->dropTable($tableName, true);
        }
    }
}

