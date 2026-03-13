<?php

namespace App\Models;

use CodeIgniter\Model;

class AppProductsLabelModel extends Model
{
    protected $table         = 'pdt_label';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'name',
        'pic',
    ];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /**
     * 取得列表，依 id 排序
     *
     * @return array
     */
    public function getList(): array
    {
        return $this->builder()
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
