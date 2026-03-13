<?php

namespace App\Models;

use CodeIgniter\Model;

class AppBicycleModel extends Model
{
    protected $table         = 'bicycle';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'cover',
        'image',
        'category_id',
        'sort',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * 依分類取得自行車列表（依 sort 排序）
     *
     * @param int $categoryId 分類 ID
     * @return array
     */
    public function getByCategoryId(int $categoryId): array
    {
        return $this->where('category_id', $categoryId)
            ->orderBy('sort', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * 取得單筆
     *
     * @param int $id
     * @return array|null
     */
    public function getById(int $id): ?array
    {
        $row = $this->find($id);
        return $row ? (is_array($row) ? $row : (array) $row) : null;
    }

    /**
     * 批次更新排序
     *
     * @param array $list [['id' => int, 'sort' => int], ...]
     * @return bool
     */
    public function updateSortOrder(array $list): bool
    {
        $db = $this->db;
        foreach ($list as $item) {
            $id   = (int) ($item['id'] ?? 0);
            $sort = (int) ($item['sort'] ?? 0);
            if ($id > 0) {
                $db->table($this->table)->where($this->primaryKey, $id)->update(['sort' => $sort]);
            }
        }
        return true;
    }
}
