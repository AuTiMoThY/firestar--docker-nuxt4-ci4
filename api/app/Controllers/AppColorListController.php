<?php

namespace App\Controllers;

use App\Models\AppColorListModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppColorListController extends BaseController
{
    protected AppColorListModel $model;

    public function __construct()
    {
        $this->model = new AppColorListModel();
    }

    /**
     * 取得所有顏色清單（依 cl_no 排序）
     */
    public function get()
    {
        try {
            $data = $this->model->getAllOrderByNo();
            return $this->response->setJSON([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ColorList get failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得顏色清單失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 新增顏色
     */
    public function add()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $rules = [
            'cl_no'   => 'required|max_length[10]',
            'cl_name' => 'required|min_length[1]|max_length[100]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $clNo   = trim((string) ($data['cl_no'] ?? ''));
        $clName = trim((string) ($data['cl_name'] ?? ''));

        try {
            $insertId = $this->model->insert([
                'cl_no'   => $clNo,
                'cl_name' => $clName,
            ]);

            if (! $insertId) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '新增顏色失敗，請稍後再試',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => '新增顏色成功',
                'data'    => ['cl_id' => $insertId],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ColorList add failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增顏色失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 更新顏色
     */
    public function update()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $clId = $data['cl_id'] ?? $data['id'] ?? null;

        if (! $clId) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少顏色 ID',
            ]);
        }

        $row = $this->model->find($clId);
        if (! $row) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '顏色不存在',
            ]);
        }

        $rules = [
            'cl_no'   => 'permit_empty|max_length[10]',
            'cl_name' => 'permit_empty|min_length[1]|max_length[100]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $updateData = [];
        if (isset($data['cl_no']) && $data['cl_no'] !== '') {
            $updateData['cl_no'] = trim((string) $data['cl_no']);
        }
        if (isset($data['cl_name']) && $data['cl_name'] !== '') {
            $updateData['cl_name'] = trim((string) $data['cl_name']);
        }

        if (empty($updateData)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => '無需更新',
            ]);
        }

        try {
            $updated = $this->model->update($clId, $updateData);
            if (! $updated) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '更新顏色失敗，請稍後再試',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新顏色成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ColorList update failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新顏色失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 刪除顏色
     */
    public function delete()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $clId = $data['cl_id'] ?? $data['id'] ?? null;

        if (! $clId) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少顏色 ID',
            ]);
        }

        try {
            $row = $this->model->find($clId);
            if (! $row) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                    'success' => false,
                    'message' => '顏色不存在',
                ]);
            }

            $deleted = $this->model->delete($clId);
            if (! $deleted) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '刪除顏色失敗，請稍後再試',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '刪除顏色成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ColorList delete failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除顏色失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }
}
