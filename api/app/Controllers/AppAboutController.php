<?php

namespace App\Controllers;

use App\Models\AppAboutModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppAboutController extends BaseController
{
    protected AppAboutModel $model;

    public function __construct()
    {
        $this->model = new AppAboutModel();
    }

    /**
     * 取得關於我們頁面內容（單筆）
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
            log_message('error', 'AppAbout get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得關於我們內容失敗',
            ]);
        }
    }

    /**
     * 儲存關於我們頁面內容（新增或更新）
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
            log_message('error', 'AppAbout save failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '儲存失敗',
            ]);
        }
    }
}
