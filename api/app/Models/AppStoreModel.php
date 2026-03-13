<?php

namespace App\Models;

use CodeIgniter\Model;

class AppStoreModel extends Model
{
    protected $table         = 'app_store';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['area', 'store', 'addr', 'phone', 'sort_order'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** 地區白名單（與前台 areaOptions 一致） */
    public const AREAS = ['north', 'middle', 'south', 'east', 'islands'];

    /**
     * 依地區取得據點列表（依 sort_order, id 排序）
     *
     * @param string|null $area 若為 null 則回傳全部
     * @return array
     */
    public function getByArea(?string $area = null): array
    {
        $builder = $this->builder()->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
        if ($area !== null && $area !== '') {
            $builder->where('area', $area);
        }
        $result = $builder->get()->getResultArray();
        return $result ?: [];
    }

    /**
     * 批次更新排序
     *
     * @param array $list [['id' => int, 'sort_order' => int], ...]
     * @return bool
     */
    public function updateSortOrder(array $list): bool
    {
        $db = $this->db;
        foreach ($list as $item) {
            $id         = (int) ($item['id'] ?? 0);
            $sortOrder  = (int) ($item['sort_order'] ?? 0);
            if ($id > 0) {
                $db->table($this->table)->where($this->primaryKey, $id)->update(['sort_order' => $sortOrder]);
            }
        }
        return true;
    }
}
