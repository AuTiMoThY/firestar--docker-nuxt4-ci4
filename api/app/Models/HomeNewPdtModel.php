<?php

namespace App\Models;

use CodeIgniter\Model;

class HomeNewPdtModel extends Model
{
    // 對應資料表：home_new_pdt
    protected $table         = 'home_new_pdt';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['product_id', 'pic', 'sort_order'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * 取得 3 個位置的設定（含商品資訊）
     *
     * @return array
     */
    public function getListWithProduct(): array
    {
        $db = \Config\Database::connect();
        $sql = "
            SELECT h.id, h.product_id, h.pic, h.sort_order,
                   p.style_num, p.name_tw, p.name_en, p.main_color, p.color
            FROM {$this->table} h
            LEFT JOIN pdt p ON p.id = h.product_id
            ORDER BY h.id ASC
        ";
        $query = $db->query($sql);
        return $query ? $query->getResultArray() : [];
    }
}

