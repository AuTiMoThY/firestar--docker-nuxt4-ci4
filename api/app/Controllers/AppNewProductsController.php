<?php

namespace App\Controllers;

use App\Models\AppNewProductsModel;
use App\Models\AppProductsModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppNewProductsController extends BaseController
{
    protected $resourceName = '最新商品';

    protected AppNewProductsModel $model;

    protected AppProductsModel $productsModel;

    public function __construct()
    {
        $this->model          = new AppNewProductsModel();
        $this->productsModel  = new AppProductsModel();
    }

    /**
     * 從 color JSON 中依 main_color 取得主圖檔名
     */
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
     * 取得指定系列的最新商品列表
     */
    public function get()
    {
        $seriesId = (int) $this->request->getGet('series_id');
        if ($seriesId < 1 || $seriesId > 3) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供有效的 series_id（1=男性、2=女性、3=高爾夫）',
            ]);
        }
        try {
            $list = $this->model->getListBySeries($seriesId);
            helper('url');
            foreach ($list as &$row) {
                $pic = $this->getMainColorPic($row);
                $row['main_color_pic']     = $pic;
                $row['main_color_pic_url'] = $pic ? base_url('uploads/products/' . $pic) : null;
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'NewProducts get failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得最新商品失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 更新指定系列的商品清單
     */
    public function update()
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $seriesId   = isset($data['series_id']) ? (int) $data['series_id'] : 0;
        $productIds = $data['product_ids'] ?? [];

        if ($seriesId < 1 || $seriesId > 3) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供有效的 series_id（1=男性、2=女性、3=高爾夫）',
            ]);
        }

        if (! is_array($productIds)) {
            $productIds = [];
        }

        try {
            $ok = $this->model->updateBySeries($seriesId, array_values($productIds));
            if (! $ok) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '更新失敗，請稍後再試',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'NewProducts update failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }
}
