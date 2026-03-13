<?php

namespace App\Controllers;

use App\Models\HomeNewPdtModel;
use CodeIgniter\HTTP\ResponseInterface;

class HomeNewPdtController extends BaseController
{
    protected $resourceName = '首頁最新商品';

    protected HomeNewPdtModel $model;

    public function __construct()
    {
        $this->model = new HomeNewPdtModel();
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
     * 取得 3 個位置的首頁最新商品設定
     */
    public function get(): ResponseInterface
    {
        try {
            $list = $this->model->getListWithProduct();
            helper('url');
            foreach ($list as &$row) {
                // 自訂首頁圖片
                $row['pic_url'] = $row['pic']
                    ? base_url('uploads/home_new_pdt/' . $row['pic'])
                    : null;

                // 若未設定自訂圖，嘗試使用商品主圖
                if (! $row['pic_url'] && ! empty($row['product_id'])) {
                    $pic = $this->getMainColorPic($row);
                    $row['main_color_pic_url'] = $pic
                        ? base_url('uploads/products/' . $pic)
                        : null;
                } else {
                    $row['main_color_pic_url'] = null;
                }
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'HomeNewPdt get failed: ' . $e->getMessage());
            return $this->response
                ->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '取得首頁最新商品失敗，請稍後再試',
                ]);
        }
    }

    /**
     * 更新單一位置設定（id 1~3）
     * 支援 body: { id, product_id?, pic? } 或 items: [{...}, ...]
     */
    public function update(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        // 若有 items 陣列，逐筆更新
        if (isset($data['items']) && is_array($data['items'])) {
            try {
                foreach ($data['items'] as $item) {
                    $this->updateOneItem($item, false);
                }
                return $this->response->setJSON([
                    'success' => true,
                    'message' => '更新成功',
                ]);
            } catch (\Throwable $e) {
                log_message('error', 'HomeNewPdt batch update failed: ' . $e->getMessage());
                return $this->response
                    ->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                    ->setJSON([
                        'success' => false,
                        'message' => '更新失敗，請稍後再試',
                    ]);
            }
        }

        // 單筆更新
        try {
            $this->updateOneItem($data, true);
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新成功',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->response
                ->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => $e->getMessage(),
                ]);
        } catch (\Throwable $e) {
            log_message('error', 'HomeNewPdt update failed: ' . $e->getMessage());
            return $this->response
                ->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '更新失敗，請稍後再試',
                ]);
        }
    }

    /**
     * 實際執行單筆更新
     *
     * @param array $data
     * @param bool $validate 是否回傳 400 錯誤（單筆模式）
     */
    private function updateOneItem(array $data, bool $validate = true): void
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id < 1 || $id > 3) {
            if ($validate) {
                throw new \InvalidArgumentException('請提供有效的 id（1~3）');
            }
            return;
        }

        $update = [];
        if (array_key_exists('product_id', $data)) {
            $update['product_id'] = (int) $data['product_id'];
        }
        if (array_key_exists('pic', $data)) {
            $update['pic'] = (string) $data['pic'];
        }

        if (empty($update)) {
            return;
        }

        $this->model->update($id, $update);
    }
}

