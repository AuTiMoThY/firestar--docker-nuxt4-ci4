<?php

namespace App\Models;

use CodeIgniter\Model;

class AppProductsColorModel extends Model
{
    protected $table         = 'pdt_color';
    protected $primaryKey    = 'c_id';
    protected $allowedFields = [
        'c_no',
        'c_stylenum',
        'c_name',
        'c_pic',
    ];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /**
     * 取得列表，可選款號/編號關鍵字搜尋與排序
     *
     * @param string $searchStyleNum 款號關鍵字（LIKE）
     * @param string $sortby 排序：'' 或 'stylenum'
     * @param string $searchCNo 編號關鍵字（LIKE）
     * @return array
     */
    public function getList(string $searchStyleNum = '', string $sortby = '', string $searchCNo = ''): array
    {
        $builder = $this->builder();

        if ($searchCNo !== '') {
            $builder->like('c_no', $searchCNo);
        }

        if ($searchStyleNum !== '') {
            $builder->like('c_stylenum', $searchStyleNum);
        }

        if ($sortby === 'stylenum') {
            $builder->orderBy('c_stylenum', 'ASC');
            $builder->orderBy('c_no', 'ASC');
        } else {
            $builder->orderBy('c_no', 'ASC');
            $builder->orderBy('c_stylenum', 'ASC');
        }

        return $builder->get()->getResultArray();
    }
}
