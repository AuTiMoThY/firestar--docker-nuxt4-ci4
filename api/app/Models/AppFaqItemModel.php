<?php

namespace App\Models;

use CodeIgniter\Model;

class AppFaqItemModel extends Model
{
    protected $table         = 'app_faq_item';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['category_id', 'title', 'content', 'sort_order'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getByCategoryId(int $categoryId): array
    {
        return $this->where('category_id', $categoryId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * @param array $list [['id' => x, 'sort_order' => y], ...]
     */
    public function updateSortOrder(array $list): bool
    {
        if (empty($list)) {
            return true;
        }
        foreach ($list as $row) {
            $id = (int) ($row['id'] ?? 0);
            $sortOrder = (int) ($row['sort_order'] ?? 0);
            if ($id > 0) {
                $this->update($id, ['sort_order' => $sortOrder]);
            }
        }
        return true;
    }
}
