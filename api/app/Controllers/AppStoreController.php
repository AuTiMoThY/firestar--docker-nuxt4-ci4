<?php

namespace App\Controllers;

use App\Models\AppStoreModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppStoreController extends BaseController
{
    protected AppStoreModel $model;

    public function __construct()
    {
        $this->model = new AppStoreModel();
    }

    /**
     * 取得經銷據點列表（可選地區參數 ?area=north|middle|south|east|islands）
     */
    public function get(): ResponseInterface
    {
        try {
            $area = $this->request->getGet('area');
            if ($area !== null && $area !== '') {
                $area = trim((string) $area);
                if (! in_array($area, AppStoreModel::AREAS, true)) {
                    return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                        'success' => false,
                        'message' => '無效的地區參數',
                    ]);
                }
            } else {
                $area = null;
            }
            $data = $this->model->getByArea($area);
            return $this->response->setJSON([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AppStore get failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得經銷據點失敗',
            ]);
        }
    }

    /**
     * 新增經銷據點
     */
    public function add(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $rules = [
            'area'  => 'required|in_list[north,middle,south,east,islands]',
            'store' => 'required|max_length[200]',
            'addr'  => 'permit_empty|max_length[500]',
            'phone' => 'permit_empty|max_length[50]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $area  = trim((string) ($data['area'] ?? ''));
        $store = trim((string) ($data['store'] ?? ''));
        $addr  = trim((string) ($data['addr'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $sortOrder = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

        try {
            $insertId = $this->model->insert([
                'area'       => $area,
                'store'      => $store,
                'addr'       => $addr,
                'phone'      => $phone,
                'sort_order' => $sortOrder,
            ]);

            if (! $insertId) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '新增經銷據點失敗',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => '新增經銷據點成功',
                'data'    => ['id' => $insertId],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AppStore add failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增經銷據點失敗',
            ]);
        }
    }

    /**
     * 更新經銷據點
     */
    public function update(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = $data['id'] ?? null;

        if (! $id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少據點 ID',
            ]);
        }

        $row = $this->model->find($id);
        if (! $row) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '據點不存在',
            ]);
        }

        $rules = [
            'area'  => 'permit_empty|in_list[north,middle,south,east,islands]',
            'store' => 'permit_empty|max_length[200]',
            'addr'  => 'permit_empty|max_length[500]',
            'phone' => 'permit_empty|max_length[50]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $updateData = [];
        if (isset($data['area']) && in_array($data['area'], AppStoreModel::AREAS, true)) {
            $updateData['area'] = $data['area'];
        }
        if (isset($data['store']) && (string) $data['store'] !== '') {
            $updateData['store'] = trim((string) $data['store']);
        }
        if (array_key_exists('addr', $data)) {
            $updateData['addr'] = trim((string) ($data['addr'] ?? ''));
        }
        if (array_key_exists('phone', $data)) {
            $updateData['phone'] = trim((string) ($data['phone'] ?? ''));
        }
        if (isset($data['sort_order'])) {
            $updateData['sort_order'] = (int) $data['sort_order'];
        }

        if (empty($updateData)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => '無需更新',
            ]);
        }

        try {
            $updated = $this->model->update($id, $updateData);
            if (! $updated) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '更新經銷據點失敗',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新經銷據點成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AppStore update failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新經銷據點失敗',
            ]);
        }
    }

    /**
     * 刪除經銷據點
     */
    public function delete(): ResponseInterface
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = $data['id'] ?? null;

        if (! $id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少據點 ID',
            ]);
        }

        try {
            $row = $this->model->find($id);
            if (! $row) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                    'success' => false,
                    'message' => '據點不存在',
                ]);
            }

            $deleted = $this->model->delete($id);
            if (! $deleted) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '刪除經銷據點失敗',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '刪除經銷據點成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AppStore delete failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除經銷據點失敗',
            ]);
        }
    }

    /**
     * 批次更新經銷據點排序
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
            log_message('error', 'AppStore updateSortOrder failed: ' . $e->getMessage());
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '排序更新失敗',
            ]);
        }
    }
}
