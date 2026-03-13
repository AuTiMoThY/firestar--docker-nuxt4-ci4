<?php

namespace App\Models;

use CodeIgniter\Model;

class AppNewProductsModel extends Model
{
    protected $table         = 'new_products';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'series_id',
        'product_id',
        'sort_order',
    ];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /**
     * 取得指定系列的最新商品列表（含商品詳情）
     *
     * @param int $seriesId 系列 ID（1=男性、2=女性、3=高爾夫）
     * @return array 依 sort_order 排序的商品列表
     */
    public function getListBySeries(int $seriesId): array
    {
        $db = \Config\Database::connect();
        $sql = "
            SELECT np.id, np.series_id, np.product_id, np.sort_order,
                   p.style_num, p.name_tw, p.name_en, p.main_color, p.color, p.year, p.size, p.price
            FROM {$this->table} np
            INNER JOIN pdt p ON p.id = np.product_id
            WHERE np.series_id = ?
            ORDER BY np.sort_order ASC, np.id ASC
        ";
        $query = $db->query($sql, [$seriesId]);
        return $query ? $query->getResultArray() : [];
    }

    /**
     * 更新指定系列的商品清單（先刪除再依序新增）
     *
     * @param int $seriesId 系列 ID
     * @param int[] $productIds 商品 ID 陣列（順序即為 sort_order）
     * @return bool
     */
    public function updateBySeries(int $seriesId, array $productIds): bool
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->where('series_id', $seriesId)->delete();

            foreach ($productIds as $index => $productId) {
                $productId = (int) $productId;
                if ($productId <= 0) {
                    continue;
                }
                $this->insert([
                    'series_id'   => $seriesId,
                    'product_id'  => $productId,
                    'sort_order'  => $index,
                ]);
            }

            $db->transComplete();
            return $db->transStatus();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
