<?php

namespace App\Controllers;

use App\Models\AppBicycleCategoryModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppBicycleCategoryController extends BaseController
{
    protected $resourceName = '自行車分類';

    protected AppBicycleCategoryModel $model;

    public function __construct()
    {
        $this->model = new AppBicycleCategoryModel();
    }

    /**
     * 取得所有分類
     */
    public function get(): ResponseInterface
    {
        try {
            $data = $this->model->getAllOrdered();
            return $this->response->setJSON([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'BicycleCategory get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得分類失敗',
            ]);
        }
    }

    /**
     * 新增分類
     */
    public function add(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $name = trim((string) ($data['name'] ?? ''));
        $custom_link = trim((string) ($data['custom_link'] ?? ''));
        $sort = isset($data['sort']) ? (int) $data['sort'] : 0;

        if ($name === '') {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請填寫分類名稱',
            ]);
        }

        try {
            $id = $this->model->insert([
                'name' => $name,
                'custom_link' => $custom_link,
                'sort' => $sort,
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
            log_message('error', 'BicycleCategory add failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗',
            ]);
        }
    }

    /**
     * 更新分類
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
        if (array_key_exists('name', $data)) {
            $update['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('custom_link', $data)) {
            $update['custom_link'] = trim((string) $data['custom_link']);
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
            log_message('error', 'BicycleCategory update failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新失敗',
            ]);
        }
    }

    /**
     * 刪除分類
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
            log_message('error', 'BicycleCategory delete failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗',
            ]);
        }
    }

    /**
     * 更新排序
     */
    public function updateSortOrder(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $list = $data['list'] ?? [];
        if (! is_array($list)) {
            $list = [];
        }
        try {
            $this->model->updateSortOrder($list);
            return $this->response->setJSON(['success' => true, 'message' => '排序更新成功']);
        } catch (\Throwable $e) {
            log_message('error', 'BicycleCategory updateSortOrder failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '排序更新失敗',
            ]);
        }
    }
}
