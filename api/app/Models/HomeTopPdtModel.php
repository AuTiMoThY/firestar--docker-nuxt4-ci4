<?php

namespace App\Models;

use CodeIgniter\Model;

class HomeTopPdtModel extends Model
{
    // 對應資料表：home_top_pdt
    protected $table         = 'home_top_pdt';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['product_id', 'sort_order', 'custom_pic'];
    protected $useTimestamps = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /** 精選商品最多筆數 */
    public const MAX_ITEMS = 4;

    /**
     * 取得精選商品列表（含商品欄位）
     */
    public function getList(): array
    {
        $db = \Config\Database::connect();
        $sql = "
            SELECT fp.id, fp.product_id, fp.sort_order, fp.custom_pic,
                   p.style_num, p.name_tw, p.name_en, p.main_color, p.color
            FROM {$this->table} fp
            INNER JOIN pdt p ON p.id = fp.product_id
            ORDER BY fp.sort_order ASC, fp.id ASC
        ";
        $query = $db->query($sql);
        return $query ? $query->getResultArray() : [];
    }

    /**
     * 目前筆數
     */
    public function getCount(): int
    {
        return (int) $this->countAll();
    }
}
