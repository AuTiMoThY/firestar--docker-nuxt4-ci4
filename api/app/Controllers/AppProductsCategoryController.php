<?php
namespace App\Controllers;

use App\Models\AppProductsCategoryModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppProductsCategoryController extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new AppProductsCategoryModel();
    }

    /**
     * 取得所有類別（樹狀）
     */
    public function get()
    {
        try {
            $tree = $this->request->getGet('tree') === '1' || $this->request->getGet('tree') === 'true';

            if ($tree) {
                $data = $this->model->getAllLevels();
            } else {
                $data = $this->model->findAll();
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsCategory get failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得產品類別失敗，請稍後再試',
                'error' => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 新增類別
     */
    public function add()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        if (!isset($data['parent_id']) || $data['parent_id'] === '' || $data['parent_id'] === null) {
            $data['parent_id'] = null;
        }

        $rules = [
            'label' => 'required|min_length[1]|max_length[150]',
            'parent_id' => 'permit_empty|is_natural',
            'sort_order' => 'permit_empty|integer',
        ];

        if (!$this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors' => $this->validator->getErrors(),
            ]);
        }

        try {
            $insertData = [
                'label' => trim($data['label']),
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
            ];

            if (isset($data['parent_id']) && $data['parent_id'] !== null && $data['parent_id'] !== '') {
                $parentId = (int) $data['parent_id'];
                $parent = $this->model->find($parentId);
                if (!$parent) {
                    return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                        'success' => false,
                        'message' => '父類別不存在',
                    ]);
                }
                $insertData['parent_id'] = $parentId;
            } else {
                $insertData['parent_id'] = null;
            }

            $insertId = $this->model->insert($insertData);

            if (!$insertId) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '新增類別失敗，請稍後再試',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => '新增類別成功',
                'data' => ['id' => $insertId],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsCategory add failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增類別失敗，請稍後再試',
                'error' => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 更新類別
     */
    public function update()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id = $data['id'] ?? null;

        if (!$id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少類別 ID',
            ]);
        }

        $level = $this->model->find($id);
        if (!$level) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '類別不存在',
            ]);
        }

        $rules = [
            'label' => 'permit_empty|min_length[1]|max_length[150]',
            'parent_id' => 'permit_empty|is_natural',
            'sort_order' => 'permit_empty|integer',
        ];

        if (!$this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors' => $this->validator->getErrors(),
            ]);
        }

        try {
            $updateData = [];
            if (isset($data['label'])) {
                $updateData['label'] = trim($data['label']);
            }
            if (isset($data['sort_order'])) {
                $updateData['sort_order'] = (int) $data['sort_order'];
            }
            if (isset($data['parent_id'])) {
                if ($data['parent_id'] === '' || $data['parent_id'] === null) {
                    $updateData['parent_id'] = null;
                } else {
                    $parentId = (int) $data['parent_id'];
                    if ($parentId === (int) $id) {
                        return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                            'success' => false,
                            'message' => '不能將自己設為父類別',
                        ]);
                    }
                    $parent = $this->model->find($parentId);
                    if (!$parent) {
                        return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                            'success' => false,
                            'message' => '父類別不存在',
                        ]);
                    }
                    $updateData['parent_id'] = $parentId;
                }
            }

            if (empty($updateData)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => '無需更新',
                ]);
            }

            $updated = $this->model->update($id, $updateData);
            if (!$updated) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '更新類別失敗，請稍後再試',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => '更新類別成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsCategory update failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新類別失敗，請稍後再試',
                'error' => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 刪除類別（有子類別時不可刪）
     */
    public function delete()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id = $data['id'] ?? null;

        if (!$id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少類別 ID',
            ]);
        }

        try {
            $level = $this->model->find($id);
            if (!$level) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                    'success' => false,
                    'message' => '類別不存在',
                ]);
            }

            $children = $this->model->getChildren($id);
            if (!empty($children)) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                    'success' => false,
                    'message' => '此類別下還有子類別，無法刪除',
                ]);
            }

            $deleted = $this->model->delete($id);
            if (!$deleted) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '刪除類別失敗，請稍後再試',
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'ProductsCategory delete failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除類別失敗，請稍後再試',
                'error' => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => '刪除類別成功',
        ]);
    }

    /**
     * 更新排序
     */
    public function updateSortOrder()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $list = is_array($data) && isset($data[0]) ? $data : ($data['list'] ?? []);

        if (empty($list) || !is_array($list)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少排序資料',
            ]);
        }

        foreach ($list as $item) {
            if (!isset($item['id']) || !isset($item['sort_order'])) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                    'success' => false,
                    'message' => '排序資料格式錯誤，缺少 id 或 sort_order',
                ]);
            }
        }

        try {
            $this->model->updateSortOrder($list);
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新排序成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsCategory updateSortOrder failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '更新排序失敗，請稍後再試',
                'error' => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }
}
