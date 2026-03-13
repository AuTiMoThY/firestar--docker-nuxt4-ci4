<?php

namespace App\Models;

use CodeIgniter\Model;

class AppBicycleCategoryModel extends Model
{
    protected $table         = 'bicycle_category';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'name',
        'custom_link',
        'sort',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * 取得所有分類（依 sort 排序）
     */
    public function getAllOrdered(): array
    {
        return $this->orderBy('sort', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /**
     * 更新排序
     *
     * @param array $list [['id' => x, 'sort' => y], ...]
     */
    public function updateSortOrder(array $list): bool
    {
        if (empty($list)) {
            return true;
        }
        foreach ($list as $item) {
            $id   = (int) ($item['id'] ?? 0);
            $sort = (int) ($item['sort'] ?? 0);
            if ($id > 0) {
                $this->update($id, ['sort' => $sort]);
            }
        }
        return true;
    }
}
