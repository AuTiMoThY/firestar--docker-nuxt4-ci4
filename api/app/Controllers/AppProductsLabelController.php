<?php

namespace App\Controllers;

use App\Models\AppProductsLabelModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppProductsLabelController extends BaseController
{
    protected AppProductsLabelModel $model;

    public function __construct()
    {
        $this->model = new AppProductsLabelModel();
    }

    /**
     * 取得列表
     */
    public function get()
    {
        try {
            $list = $this->model->getList();

            helper('url');
            foreach ($list as &$row) {
                $row['pic_url'] = '';
                if (! empty($row['pic'])) {
                    $row['pic_url'] = base_url('uploads/label/' . $row['pic']);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsLabel get failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得列表失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 新增一筆（pic 為已上傳至 uploads/label/ 的檔名）
     */
    public function add()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $rules = [
            'name' => 'required|min_length[1]|max_length[150]',
            'pic'  => 'required|max_length[255]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $pic  = trim((string) ($data['pic'] ?? ''));

        try {
            $insertId = $this->model->insert([
                'name' => $name,
                'pic'  => $pic,
            ]);

            if (! $insertId) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '新增失敗，請稍後再試',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => '新增成功',
                'data'    => ['id' => $insertId],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsLabel add failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 更新（pic 選填，有送才更新）
     */
    public function update()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = $data['id'] ?? null;

        if (! $id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 id',
            ]);
        }

        $row = $this->model->find($id);
        if (! $row) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '該筆資料不存在',
            ]);
        }

        $rules = [
            'name' => 'permit_empty|min_length[1]|max_length[150]',
            'pic'  => 'permit_empty|max_length[255]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $update = [];
        if (array_key_exists('name', $data)) {
            $update['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('pic', $data)) {
            $update['pic'] = trim((string) $data['pic']);
        }

        if (empty($update)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => '無需更新',
            ]);
        }

        try {
            $this->model->update($id, $update);
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsLabel update failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 刪除
     */
    public function delete()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = $data['id'] ?? null;

        if (! $id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 id',
            ]);
        }

        $row = $this->model->find($id);
        if (! $row) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '該筆資料不存在',
            ]);
        }

        try {
            $this->model->delete($id);
            return $this->response->setJSON([
                'success' => true,
                'message' => '刪除成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsLabel delete failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }
}
