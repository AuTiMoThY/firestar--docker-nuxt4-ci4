<?php

namespace App\Models;

use CodeIgniter\Model;

class AppColorListModel extends Model
{
    protected $table         = 'color_list';
    protected $primaryKey    = 'cl_id';
    protected $allowedFields = [
        'cl_no',
        'cl_name',
        'sort_order',
    ];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /**
     * 取得所有顏色清單，依 cl_no 排序
     *
     * @return array
     */
    public function getAllOrderByNo(): array
    {
        $builder = $this->builder();
        $builder->orderBy('cl_no', 'ASC');
        return $builder->get()->getResultArray();
    }

    /**
     * 依 cl_no 檢查是否已存在（排除指定 cl_id，用於更新時）
     *
     * @param string $clNo
     * @param int|null $excludeClId
     * @return bool
     */
    public function existsByNo(string $clNo, ?int $excludeClId = null): bool
    {
        $builder = $this->builder();
        $builder->where('cl_no', $clNo);
        if ($excludeClId !== null) {
            $builder->where('cl_id !=', $excludeClId);
        }
        return $builder->countAllResults() > 0;
    }
}
