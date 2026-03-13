<?php

namespace App\Controllers;

use App\Models\HomeBannerModel;
use CodeIgniter\HTTP\ResponseInterface;

class HomeBannerController extends BaseController
{
    protected $resourceName = '首頁橫幅';

    protected HomeBannerModel $model;

    public function __construct()
    {
        $this->model = new HomeBannerModel();
    }

    /**
     * 依位置取得 Banner 列表（開放給前台未登入使用）
     */
    public function get(): ResponseInterface
    {
        $position = (int) $this->request->getGet('position');
        if ($position !== HomeBannerModel::POSITION_TOP && $position !== HomeBannerModel::POSITION_BOTTOM) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供有效的 position（1=上方、2=下方）',
            ]);
        }
        try {
            $list = $this->model->getByPosition($position);
            helper('url');
            foreach ($list as &$row) {
                $row['pic_url']    = $row['pic'] ? base_url('uploads/banner/' . $row['pic']) : '';
                $row['pic_m_url']  = $row['pic_m'] ? base_url('uploads/banner/' . $row['pic_m']) : '';
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Banner get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得橫幅失敗',
            ]);
        }
    }

    /**
     * 新增
     */
    public function add(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $position  = isset($data['position']) ? (int) $data['position'] : 0;
        $pic       = $data['pic'] ?? '';
        $picM      = $data['pic_m'] ?? '';
        $sortOrder = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

        if ($position !== HomeBannerModel::POSITION_TOP && $position !== HomeBannerModel::POSITION_BOTTOM) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供有效的 position（1=上方、2=下方）',
            ]);
        }

        $linkType      = isset($data['link_type']) ? (string) $data['link_type'] : '';
        $linkProductId = isset($data['link_product_id']) ? (int) $data['link_product_id'] : 0;
        $linkUrl       = isset($data['link_url']) ? (string) $data['link_url'] : '';

        try {
            $id = $this->model->insert([
                'position'        => $position,
                'pic'             => $pic,
                'pic_m'           => $picM,
                'sort_order'      => $sortOrder,
                'link_type'       => $linkType,
                'link_product_id' => $linkProductId,
                'link_url'        => $linkUrl,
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
            log_message('error', 'Banner add failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗',
            ]);
        }
    }

    /**
     * 更新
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
        if (array_key_exists('pic', $data)) {
            $update['pic'] = $data['pic'];
        }
        if (array_key_exists('pic_m', $data)) {
            $update['pic_m'] = $data['pic_m'];
        }
        if (array_key_exists('sort_order', $data)) {
            $update['sort_order'] = (int) $data['sort_order'];
        }
        if (array_key_exists('link_type', $data)) {
            $update['link_type'] = (string) $data['link_type'];
        }
        if (array_key_exists('link_product_id', $data)) {
            $update['link_product_id'] = (int) $data['link_product_id'];
        }
        if (array_key_exists('link_url', $data)) {
            $update['link_url'] = (string) $data['link_url'];
        }

        if (empty($update)) {
            return $this->response->setJSON(['success' => true, 'message' => '無須更新']);
        }

        try {
            $this->model->update($id, $update);
            return $this->response->setJSON(['success' => true, 'message' => '更新成功']);
        } catch (\Throwable $e) {
            log_message('error', 'Banner update failed: ' . $e->getMessage());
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
        $id = (int) $this->request->getJSON(true)['id'] ?: (int) $this->request->getGet('id');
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
            log_message('error', 'Banner delete failed: ' . $e->getMessage());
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
            log_message('error', 'Banner updateSortOrder failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新排序失敗',
            ]);
        }
    }
}
