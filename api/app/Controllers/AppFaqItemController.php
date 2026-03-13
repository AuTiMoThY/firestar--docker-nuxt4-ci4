<?php

namespace App\Controllers;

use App\Models\AppFaqItemModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppFaqItemController extends BaseController
{
    protected $resourceName = '常見問題項目';

    protected AppFaqItemModel $model;

    public function __construct()
    {
        $this->model = new AppFaqItemModel();
    }

    /**
     * 取得所有問題（可選依分類）
     */
    public function get(): ResponseInterface
    {
        try {
            $categoryId = (int) $this->request->getGet('category_id');
            if ($categoryId > 0) {
                $data = $this->model->getByCategoryId($categoryId);
            } else {
                $data = $this->model->orderBy('category_id', 'ASC')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'FaqItem get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得問題失敗',
            ]);
        }
    }

    public function add(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : 0;
        $title = isset($data['title']) ? (string) $data['title'] : '';
        $content = isset($data['content']) ? (string) $data['content'] : '';
        $sortOrder = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

        if ($categoryId <= 0) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '請選擇分類',
            ]);
        }

        try {
            $id = $this->model->insert([
                'category_id' => $categoryId,
                'title'       => $title,
                'content'     => $content,
                'sort_order'  => $sortOrder,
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
            log_message('error', 'FaqItem add failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗',
            ]);
        }
    }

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
        if (array_key_exists('category_id', $data)) {
            $update['category_id'] = (int) $data['category_id'];
        }
        if (array_key_exists('title', $data)) {
            $update['title'] = (string) $data['title'];
        }
        if (array_key_exists('content', $data)) {
            $update['content'] = (string) $data['content'];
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
            log_message('error', 'FaqItem update failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新失敗',
            ]);
        }
    }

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
            log_message('error', 'FaqItem delete failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗',
            ]);
        }
    }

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
            log_message('error', 'FaqItem updateSortOrder failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '排序更新失敗',
            ]);
        }
    }
}
