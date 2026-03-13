<?php

namespace App\Models;

use CodeIgniter\Model;

class AppProductsModel extends Model
{
    protected $table         = 'pdt';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'year',
        'style_num',
        'main_color',
        'category_id',
        'name_tw',
        'name_en',
        'color',
        'label',
        'price',
        'size',
        'description',
        'version',
        'ingredient',
        'washing',
        'other',
        'content',
        'sort',
    ];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /**
     * 取得列表（支援款號搜尋、分類篩選）
     * 不傳 page / per_page 時回傳全部筆數；有傳則分頁。
     *
     * @param string|null $searchStyleNum 款號關鍵字
     * @param int|null $page 頁碼（null 表示不分頁，回傳全部）
     * @param int|null $perPage 每頁筆數（null 表示不分頁）
     * @param int[]|null $categoryLeafIds 要篩選的第三層分類 ID 列表（可由 Controller 依選中的第一/二/三層解析），null 或空陣列表示不篩選
     * @return array{list: array, total: int}
     */
    /**
     * 列表查詢只選列表頁必要欄位，減少大欄位（description, content, color 等）的讀取與傳輸。
     * main_color + color 為計算主圖 main_color_pic_url 所需。
     */
    private const LIST_SELECT = 'id, year, style_num, main_color, color, category_id, name_tw, name_en, size, price';

    public function getList(?string $searchStyleNum = null, ?int $page = null, ?int $perPage = null, ?array $categoryLeafIds = null): array
    {
        $builder = $this->builder()->select(self::LIST_SELECT);
        if ($searchStyleNum !== null && $searchStyleNum !== '') {
            $builder->like('style_num', $searchStyleNum);
        }
        if (! empty($categoryLeafIds)) {
            $safeIds = array_map('intval', $categoryLeafIds);
            $safeIds = array_filter($safeIds, fn ($id) => $id > 0);
            if ($safeIds !== []) {
                $conditions = [];
                foreach ($safeIds as $cid) {
                    $conditions[] = "FIND_IN_SET({$cid}, category_id) > 0";
                }
                $builder->where('(' . implode(' OR ', $conditions) . ')', null, false);
            }
        }
        $total = $builder->countAllResults(false);

        // $builder->orderBy('year', 'DESC');
        // $builder->orderBy('style_num', 'DESC');
        // $builder->orderBy('sort', 'ASC');
        $builder->orderBy('id', 'DESC');

        if ($perPage !== null && $perPage > 0 && $page !== null && $page >= 1) {
            $builder->limit($perPage, ($page - 1) * $perPage);
        }

        $list = $builder->get()->getResultArray();
        return ['list' => $list, 'total' => $total];
    }

    /**
     * 依分類 ID 取得商品列表（category_id 可能為單一 ID 或逗號分隔多個）
     *
     * @param int $categoryId 分類 ID（對應 pdt_category.id）
     * @param int|null $page 頁碼（null 表示不分頁）
     * @param int|null $perPage 每頁筆數（null 表示不分頁）
     * @return array{list: array, total: int}
     */
    public function getByCategoryId(int $categoryId, ?int $page = null, ?int $perPage = null): array
    {
        $builder = $this->builder()->select(self::LIST_SELECT);
        // category_id 可能為單一 "5" 或逗號分隔 "5,6"，FIND_IN_SET 皆可匹配（(int) 已防注入）
        $cid = (int) $categoryId;
        $builder->where("FIND_IN_SET({$cid}, category_id) > 0", null, false);

        $total = $builder->countAllResults(false);

        $builder->orderBy('year', 'DESC');
        $builder->orderBy('style_num', 'ASC');

        if ($perPage !== null && $perPage > 0 && $page !== null && $page >= 1) {
            $builder->limit($perPage, ($page - 1) * $perPage);
        }

        $list = $builder->get()->getResultArray();
        return ['list' => $list, 'total' => $total];
    }

    /**
     * 依 ID 取得一筆
     *
     * @param int $id
     * @return array|null
     */
    public function getById(int $id): ?array
    {
        $row = $this->find($id);
        return $row ? (array) $row : null;
    }
}
