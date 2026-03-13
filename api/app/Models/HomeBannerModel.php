<?php

namespace App\Models;

use CodeIgniter\Model;

class HomeBannerModel extends Model
{
    // 對應資料表：home_banner
    protected $table         = 'home_banner';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'position',
        'pic',
        'pic_m',
        'sort_order',
        'link_type',
        'link_product_id',
        'link_url',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** 位置：上方 */
    public const POSITION_TOP = 1;
    /** 位置：下方 */
    public const POSITION_BOTTOM = 2;

    /**
     * 依位置取得列表
     */
    public function getByPosition(int $position): array
    {
        return $this->where('position', $position)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
