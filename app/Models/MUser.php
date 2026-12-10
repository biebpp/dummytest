<?php

namespace App\Models;

use CodeIgniter\Model;

class MUser extends Model
{
    protected $table = 'msuser';
    protected $primaryKey = 'userid';
    protected $returnType = 'array';

    public function __construct()
    {
        parent::__construct();
    }

    public function searchable()
    {
        return [
            null,
            "username",
            "fullname",
            "email",
            null,
            null,
        ];
    }

    public function datatable()
    {
        return $this->builder();
    }

    protected $allowedFields = [
        'username',
        'fullname',
        'email',
        'telp',
        'password',
    ];

    public function getByName($name)
    {
        return $this->db->table('msuser')
            ->where('LOWER(username)', strtolower($name))
            ->get()
            ->getRowArray();
    }

    public function getOne($id)
    {
        return $this->db->table('msuser')
            ->where('userid', $id)
            ->get()
            ->getRowArray();
    }

    public function store($data)
    {
        return $this->insert($data);
    }

    public function edit($data, $id)
    {
        return $this->update($id, $data);
    }

    public function destroy($column, $value)
    {
        return $this->builder()
            ->where($column, $value)
            ->delete();
    }
}
