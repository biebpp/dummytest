<?php

namespace App\Models;

use CodeIgniter\Model;

class MCategory extends Model
{
    protected $table = 'mscategory';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'categoryname',
        'description',
        'filepath',
        'createdby',
        'createddate',
        'updatedby',
        'updateddate'
    ];

    public function __construct()
    {
        parent::__construct();
        $this->builder = $this->db->table($this->table);
    }

    public function searchable()
    {
        return [
            null,
            "mscategory.categoryname",
            "mscategory.description",
            "mscategory.filepath",
            "creator.username",
            "updater.username",
            null,
            null,
        ];
    }

    public function datatable($createdby = null)
    {
        $builder = $this->db->table($this->table);

        $builder->select('mscategory.*,
        creator.username AS createdby_username,
        updater.username AS updatedby_username')
            ->join(
                'msuser AS creator',
                'mscategory.createdby = creator.userid',
                'left'
            )
            ->join(
                'msuser AS updater',
                'mscategory.updatedby = updater.userid',
                'left'
            );

        if (!empty($createdby)) {
            $builder->where('mscategory.createdby', $createdby);
        }

        return $builder;
    }

    public function getByName($name)
    {
        return $this->db->table('mscategory')
            ->where('LOWER(mscategory.categoryname)', strtolower($name))
            ->get()
            ->getRowArray();
    }

    public function getOne($categoryid)
    {
        return $this->builder->where("id", $categoryid)->get()->getRowArray();
    }

    public function getProduct($categoryid)
    {
        return $this->builder->select('msproduct.*');
    }

    public function store($data)
    {
        return $this->builder->insert($data);
    }

    public function edit($data, $id)
    {
        return $this->builder->update($data, ['id' => $id]);
    }

    public function destroy($column, $value)
    {
        return $this->builder->delete([$column => $value]);
    }
}