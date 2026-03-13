<?php

namespace App\Controllers;

use App\Models\AppBicycleModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppBicycleController extends BaseController
{
    protected $resourceName = '自行車系列';

    protected AppBicycleModel $model;

    public function __construct()
    {
        $this->model = new AppBicycleModel();
    }

    /**
     * 依分類取得自行車列表（含 cover_url, image_url）
     */
    public function get(): ResponseInterface
    {
        $categoryId = (int) $this->request->getGet('category_id');
        if ($categoryId < 1) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供有效的 category_id',
            ]);
        }
        try {
            $list = $this->model->getByCategoryId($categoryId);
            helper('url');
            foreach ($list as &$row) {
                $row['cover_url'] = ! empty($row['cover'])
                    ? base_url('uploads/bicycle/' . $row['cover'])
                    : '';
                $row['image_url'] = ! empty($row['image'])
                    ? base_url('uploads/bicycle/' . $row['image'])
                    : '';
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Bicycle get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得列表失敗',
            ]);
        }
    }

    /**
     * 依分類取得自行車列表（含 cover_url, image_url）
     */
    public function getByCategoryId(): ResponseInterface
    {
        $categoryId = (int) $this->request->getGet('category_id');
        if ($categoryId < 1) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供有效的 category_id',
            ]);
        }
        try {
            $list = $this->model->getByCategoryId($categoryId);
            helper('url');
            foreach ($list as &$row) {
                $row['cover_url'] = ! empty($row['cover'])
                    ? base_url('uploads/bicycle/' . $row['cover'])
                    : '';
                $row['image_url'] = ! empty($row['image'])
                    ? base_url('uploads/bicycle/' . $row['image'])
                    : '';
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Bicycle getByCategoryId failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得列表失敗',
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
        $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : 0;
        $cover      = trim((string) ($data['cover'] ?? ''));
        $image      = trim((string) ($data['image'] ?? ''));
        $sort       = isset($data['sort']) ? (int) $data['sort'] : 0;

        if ($categoryId < 1) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請選擇分類',
            ]);
        }

        try {
            $id = $this->model->insert([
                'category_id' => $categoryId,
                'cover'       => $cover ?: null,
                'image'       => $image ?: null,
                'sort'        => $sort,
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
            log_message('error', 'Bicycle add failed: ' . $e->getMessage());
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
        if (array_key_exists('cover', $data)) {
            $update['cover'] = trim((string) $data['cover']) ?: null;
        }
        if (array_key_exists('image', $data)) {
            $update['image'] = trim((string) $data['image']) ?: null;
        }
        if (array_key_exists('category_id', $data)) {
            $update['category_id'] = (int) $data['category_id'];
        }
        if (array_key_exists('sort', $data)) {
            $update['sort'] = (int) $data['sort'];
        }
        if (empty($update)) {
            return $this->response->setJSON(['success' => true, 'message' => '無須更新']);
        }

        try {
            $this->model->update($id, $update);
            return $this->response->setJSON(['success' => true, 'message' => '更新成功']);
        } catch (\Throwable $e) {
            log_message('error', 'Bicycle update failed: ' . $e->getMessage());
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
        $id = (int) $this->request->getPost('id') ?: (int) $this->request->getGet('id');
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
            log_message('error', 'Bicycle delete failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗',
            ]);
        }
    }

    /**
     * 批次更新自行車排序
     */
    public function updateSortOrder(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true);
        if (! is_array($data)) {
            $raw = $this->request->getRawInput();
            if (is_string($raw)) {
                $data = json_decode($raw, true);
            }
            $data = is_array($data) ? $data : [];
        }
        $list = $data['list'] ?? [];
        if (! is_array($list)) {
            $list = [];
        }
        if (empty($list)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請提供排序資料（list 不可為空）',
            ]);
        }
        try {
            $this->model->updateSortOrder($list);
            return $this->response->setJSON(['success' => true, 'message' => '排序更新成功']);
        } catch (\Throwable $e) {
            log_message('error', 'Bicycle updateSortOrder failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '排序更新失敗',
            ]);
        }
    }
}
