<?php

namespace App\Controllers;

use App\Models\HomeTopPdtModel;
use App\Models\AppProductsModel;
use CodeIgniter\HTTP\ResponseInterface;

class HomeTopPdtController extends BaseController
{
    protected $resourceName = '精選商品';

    protected HomeTopPdtModel $model;

    protected AppProductsModel $productsModel;

    public function __construct()
    {
        $this->model          = new HomeTopPdtModel();
        $this->productsModel  = new AppProductsModel();
    }

    private function getMainColorPic(array $row): ?string
    {
        $mainColor = isset($row['main_color']) ? (int) $row['main_color'] : null;
        $colorJson = $row['color'] ?? '[]';
        if ($mainColor === null || $colorJson === '') {
            return null;
        }
        $arr = json_decode($colorJson, true);
        if (! is_array($arr)) {
            return null;
        }
        foreach ($arr as $item) {
            if (isset($item['color_id']) && (int) $item['color_id'] === $mainColor && ! empty($item['color_pic'])) {
                return $item['color_pic'];
            }
        }
        return isset($arr[0]['color_pic']) ? $arr[0]['color_pic'] : null;
    }

    /**
     * 取得精選商品列表
     */
    public function get(): ResponseInterface
    {
        try {
            $list = $this->model->getList();
            helper('url');
            foreach ($list as &$row) {
                if (! empty($row['custom_pic'])) {
                    $row['pic_url'] = base_url('uploads/featured/' . $row['custom_pic']);
                } else {
                    $pic = $this->getMainColorPic($row);
                    $row['pic_url'] = $pic ? base_url('uploads/products/' . $pic) : null;
                }
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'HomeTopPdt get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得精選商品失敗',
            ]);
        }
    }

    /**
     * 新增（選一商品加入精選，最多 4 筆）
     */
    public function add(): ResponseInterface
    {
        $this->checkAuth();
        $data     = $this->request->getJSON(true) ?: $this->request->getPost();
        $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;
        $customPic = $data['custom_pic'] ?? '';

        if ($productId <= 0) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請選擇商品',
            ]);
        }

        if ($this->model->getCount() >= HomeTopPdtModel::MAX_ITEMS) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '精選商品最多 ' . HomeTopPdtModel::MAX_ITEMS . ' 項',
            ]);
        }

        $exists = $this->model->where('product_id', $productId)->first();
        if ($exists) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '該商品已在精選中',
            ]);
        }

        try {
            $maxSort = $this->model->selectMax('sort_order')->first();
            $sortOrder = $maxSort && isset($maxSort['sort_order']) ? (int) $maxSort['sort_order'] + 1 : 0;
            $id = $this->model->insert([
                'product_id'  => $productId,
                'sort_order'  => $sortOrder,
                'custom_pic'  => $customPic,
            ]);
            if (! $id) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '新增失敗',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '新增成功',
                'id'      => (int) $id,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'HomeTopPdt add failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗',
            ]);
        }
    }

    /**
     * 更新（custom_pic 或 sort_order）
     */
    public function update(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id <= 0) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 ID',
            ]);
        }

        $update = [];
        if (array_key_exists('custom_pic', $data)) {
            $update['custom_pic'] = $data['custom_pic'];
        }
        if (array_key_exists('sort_order', $data)) {
            $update['sort_order'] = (int) $data['sort_order'];
        }

        if (empty($update)) {
            return $this->response->setJSON(['success' => true, 'message' => '無須更新']);
        }

        try {
            $this->model->update($id, $update);
            return $this->response->setJSON(['success' => true, 'message' => '更新成功']);
        } catch (\Throwable $e) {
            log_message('error', 'HomeTopPdt update failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新失敗',
            ]);
        }
    }

    /**
     * 刪除
     */
    public function delete(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id <= 0) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 ID',
            ]);
        }
        try {
            $this->model->delete($id);
            return $this->response->setJSON(['success' => true, 'message' => '刪除成功']);
        } catch (\Throwable $e) {
            log_message('error', 'HomeTopPdt delete failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗',
            ]);
        }
    }

    /**
     * 更新排序（傳入 id 陣列，依序為 sort_order 0,1,2...）
     */
    public function updateSortOrder(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $ids  = $data['ids'] ?? [];
        if (! is_array($ids)) {
            $ids = [];
        }

        try {
            foreach ($ids as $index => $id) {
                $id = (int) $id;
                if ($id <= 0) {
                    continue;
                }
                $this->model->update($id, ['sort_order' => $index]);
            }
            return $this->response->setJSON(['success' => true, 'message' => '排序已更新']);
        } catch (\Throwable $e) {
            log_message('error', 'HomeTopPdt updateSortOrder failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新排序失敗',
            ]);
        }
    }
}
