<?php

namespace App\Controllers;

use App\Models\HomeLinksModel;
use CodeIgniter\HTTP\ResponseInterface;

class HomeLinksController extends BaseController
{
    protected $resourceName = '首頁連結';

    protected HomeLinksModel $model;

    public function __construct()
    {
        $this->model = new HomeLinksModel();
    }

    /**
     * 取得所有首頁連結
     */
    public function get(): ResponseInterface
    {
        try {
            $list = $this->model->getList();
            helper('url');
            foreach ($list as &$row) {
                $row['image_url'] = $row['image_path']
                    ? base_url('uploads/home_links/' . $row['image_path'])
                    : '';
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'HomeLinks get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得失敗',
            ]);
        }
    }

    /**
     * 更新一筆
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
        if (array_key_exists('title', $data)) {
            $update['title'] = $data['title'];
        }
        if (array_key_exists('url', $data)) {
            $update['url'] = $data['url'];
        }
        if (array_key_exists('image_path', $data)) {
            $update['image_path'] = $data['image_path'];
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
            log_message('error', 'HomeLinks update failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新失敗',
            ]);
        }
    }
}
