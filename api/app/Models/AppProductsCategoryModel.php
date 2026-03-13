<?php
namespace App\Models;

use CodeIgniter\Model;

class AppProductsCategoryModel extends Model
{
    protected $table = 'pdt_category';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'parent_id',
        'label',
        'sort_order',
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * 取得所有類別（樹狀結構）
     * @return array
     */
    public function getAllLevels()
    {
        $builder = $this->builder();
        $builder->orderBy('sort_order', 'ASC');
        $builder->orderBy('id', 'ASC');
        $levels = $builder->get()->getResultArray();
        return $this->buildTree($levels);
    }

    /**
     * 建立樹狀結構
     * @param array $levels 所有層級資料
     * @param int|null $parentId 父層級 ID
     * @return array
     */
    private function buildTree($levels, $parentId = null)
    {
        $tree = [];

        foreach ($levels as $level) {
            $levelParentId = isset($level['parent_id']) && $level['parent_id'] !== null
                ? (int) $level['parent_id'] : null;

            if ($levelParentId === $parentId) {
                $children = $this->buildTree($levels, (int) $level['id']);
                if (!empty($children)) {
                    $level['children'] = $children;
                }
                $tree[] = $level;
            }
        }

        return $tree;
    }

    /**
     * 取得指定節點下所有「葉子」分類 ID（商品 category_id 存的是第三層/葉子 ID）
     * 用於篩選：選第一層或第二層時，需解析出底下所有第三層 ID 再篩選商品。
     *
     * @param int $categoryId 分類 ID（可為第一層、第二層或第三層）
     * @return int[] 葉子節點 ID 陣列，若該節點本身為葉子則含自身
     */
    public function getLeafIdsUnder(int $categoryId): array
    {
        $all    = $this->builder()->select('id, parent_id')->get()->getResultArray();
        $byId   = [];
        $childIds = [];
        foreach ($all as $row) {
            $id   = (int) $row['id'];
            $pid  = isset($row['parent_id']) && $row['parent_id'] !== '' ? (int) $row['parent_id'] : null;
            $byId[$id] = true;
            if ($pid !== null) {
                if (! isset($childIds[$pid])) {
                    $childIds[$pid] = [];
                }
                $childIds[$pid][] = $id;
            }
        }
        if (! isset($byId[$categoryId])) {
            return [];
        }
        $collectLeaves = function (int $id) use (&$collectLeaves, $childIds): array {
            $kids = $childIds[$id] ?? [];
            if ($kids === []) {
                return [$id];
            }
            $out = [];
            foreach ($kids as $kid) {
                $out = array_merge($out, $collectLeaves($kid));
            }
            return $out;
        };
        return $collectLeaves($categoryId);
    }

    /**
     * 取得指定層級的子層級
     * @param int $parentId 父層級 ID
     * @return array
     */
    public function getChildren($parentId)
    {
        $builder = $this->builder();
        $builder->where('parent_id', $parentId);
        $builder->orderBy('sort_order', 'ASC');
        $builder->orderBy('id', 'ASC');
        return $builder->get()->getResultArray();
    }

    /**
     * 更新排序順序
     * @param array $list 排序順序列表 [['id' => x, 'sort_order' => y], ...]
     * @return bool
     */
    public function updateSortOrder($list)
    {
        if (empty($list) || !is_array($list)) {
            throw new \InvalidArgumentException('updateBatch() has no data.');
        }

        $validList = [];
        foreach ($list as $item) {
            if (isset($item['id']) && isset($item['sort_order'])) {
                $validList[] = [
                    'id' => (int) $item['id'],
                    'sort_order' => (int) $item['sort_order'],
                ];
            }
        }

        if (empty($validList)) {
            throw new \InvalidArgumentException('updateBatch() has no data.');
        }

        $this->updateBatch($validList, 'id');
        return true;
    }
}
