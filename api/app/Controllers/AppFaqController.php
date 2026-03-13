<?php

namespace App\Controllers;

use App\Models\AppFaqModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppFaqController extends BaseController
{
    protected AppFaqModel $model;

    public function __construct()
    {
        $this->model = new AppFaqModel();
    }

    /**
     * 取得常見問題頁面說明內容（單筆）
     */
    public function get(): ResponseInterface
    {
        try {
            $row = $this->model->first();
            return $this->response->setJSON([
                'success' => true,
                'data'    => $row,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AppFaq get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得常見問題說明失敗',
            ]);
        }
    }

    /**
     * 儲存常見問題頁面說明內容（新增或更新）
     */
    public function save(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $content = isset($data['content']) ? (string) $data['content'] : '';

        try {
            $existing = $this->model->first();
            if ($existing) {
                $this->model->update($existing['id'], ['content' => $content]);
            } else {
                $this->model->insert(['content' => $content]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '儲存成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AppFaq save failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '儲存失敗',
            ]);
        }
    }
}
