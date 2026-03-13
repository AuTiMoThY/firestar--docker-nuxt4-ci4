<?php

namespace App\Controllers;

use App\Models\AppProductsModel;
use App\Models\AppProductsCategoryModel;
use App\Models\AppProductsColorModel;
use App\Models\AppProductsLabelModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppProductsController extends BaseController
{
    protected $resourceName = '商品';

    protected AppProductsModel $model;

    protected AppProductsCategoryModel $categoryModel;

    public function __construct()
    {
        $this->model         = new AppProductsModel();
        $this->categoryModel = new AppProductsCategoryModel();
    }

    /**
     * 從 color JSON 中依 main_color 取得主圖檔名
     */
    private function getMainColorPic(array $row): ?string
    {
        $mainColor = isset($row['main_color']) ? (int) $row['main_color'] : null;
        $colorJson = $row['color'] ?? '[]';
        if ($mainColor === null || $colorJson === '') {
            return null;
        }
        $arr = json_decode($colorJson, true);
        if (! is_array($arr)) {
            return null;
        }
        foreach ($arr as $item) {
            if (isset($item['color_id']) && (int) $item['color_id'] === $mainColor && ! empty($item['color_pic'])) {
                return $item['color_pic'];
            }
        }
        return isset($arr[0]['color_pic']) ? $arr[0]['color_pic'] : null;
    }

    /**
     * 取得列表（支援款號搜尋、分頁）
     */
    public function get()
    {
        try {
            $searchStyleNum  = $this->request->getGet('search_style_num');
            $categoryIdGet   = $this->request->getGet('category_id');
            $categoryId      = $categoryIdGet !== null && $categoryIdGet !== '' ? (int) $categoryIdGet : null;
            $categoryLeafIds = null;
            if ($categoryId !== null && $categoryId > 0) {
                $categoryLeafIds = $this->categoryModel->getLeafIdsUnder($categoryId);
            }
            $pageGet    = $this->request->getGet('page');
            $perPageGet = $this->request->getGet('per_page');
            $page       = $pageGet !== null && $pageGet !== '' ? (int) $pageGet : null;
            $perPage    = $perPageGet !== null && $perPageGet !== '' ? (int) $perPageGet : null;
            if ($perPage !== null) {
                $perPage = min(max($perPage, 1), 100);
            }

            $result = $this->model->getList($searchStyleNum, $page, $perPage, $categoryLeafIds);
            $list   = $result['list'];
            $total  = $result['total'];

            helper('url');
            foreach ($list as &$row) {
                $pic = $this->getMainColorPic($row);
                $row['main_color_pic'] = $pic;
                $row['main_color_pic_url'] = $pic ? base_url('uploads/products/' . $pic) : null;
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
                'total'   => $total,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Products get failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得列表失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 依分類 ID 取得商品列表（支援分頁）
     */
    public function getByCategoryId()
    {
        $categoryId = (int) $this->request->getGet('category_id');
        if (! $categoryId) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 category_id',
            ]);
        }
        $pageGet    = $this->request->getGet('page');
        $perPageGet = $this->request->getGet('per_page');
        $page       = $pageGet !== null && $pageGet !== '' ? (int) $pageGet : null;
        $perPage    = $perPageGet !== null && $perPageGet !== '' ? (int) $perPageGet : null;
        if ($perPage !== null) {
            $perPage = min(max($perPage, 1), 100);
        }

        try {
            $result = $this->model->getByCategoryId($categoryId, $page, $perPage);
            $list   = $result['list'];
            $total  = $result['total'];

            helper('url');
            foreach ($list as &$row) {
                $pic = $this->getMainColorPic($row);
                $row['main_color_pic']     = $pic;
                $row['main_color_pic_url'] = $pic ? base_url('uploads/products/' . $pic) : null;
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => [
                    'list'  => $list,
                    'total' => $total,
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Products getByCategoryId failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得資料失敗',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 依 ID 取得一筆
     */
    public function getById()
    {
        $id = (int) $this->request->getGet('id');
        if (! $id) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 id',
            ]);
        }
        try {
            $row = $this->model->getById($id);
            if (! $row) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                    'success' => false,
                    'message' => '該筆資料不存在',
                ]);
            }
            $pic = $this->getMainColorPic($row);
            $row['main_color_pic']     = $pic;
            $row['main_color_pic_url'] = $pic ? base_url('uploads/products/' . $pic) : null;
            helper('url');
            if (! empty($row['color'])) {
                $colorArr = json_decode($row['color'], true);
                if (is_array($colorArr)) {
                    $colorModel = new AppProductsColorModel();
                    foreach ($colorArr as &$c) {
                        $c['color_pic_url'] = ! empty($c['color_pic']) ? base_url('uploads/products/' . $c['color_pic']) : null;
                        $colorId = isset($c['color_id']) ? (int) $c['color_id'] : 0;
                        if ($colorId > 0) {
                            $colorRow = $colorModel->find($colorId);
                            if ($colorRow) {
                                $c['c_no']      = $colorRow['c_no'] ?? '';
                                $c['c_name']   = $colorRow['c_name'] ?? '';
                                $c['c_pic']    = $colorRow['c_pic'] ?? '';
                                $c['c_pic_url'] = ! empty($colorRow['c_pic'])
                                    ? base_url('uploads/color/' . $colorRow['c_pic']) : '';
                            }
                        }
                    }
                    $row['color_arr'] = $colorArr;
                }
            }
            if (! empty($row['label'])) {
                $labelIds = array_filter(array_map('intval', explode(',', (string) $row['label'])));
                if ($labelIds !== []) {
                    $labelModel = new AppProductsLabelModel();
                    $row['label_arr'] = [];
                    foreach ($labelIds as $lid) {
                        if ($lid <= 0) {
                            continue;
                        }
                        $labelRow = $labelModel->find($lid);
                        if ($labelRow) {
                            $labelRow['pic_url'] = ! empty($labelRow['pic'])
                                ? base_url('uploads/label/' . $labelRow['pic']) : '';
                            $row['label_arr'][] = $labelRow;
                        }
                    }
                }
            }
            return $this->response->setJSON([
                'success' => true,
                'data'    => $row,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Products getById failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得資料失敗',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 新增
     */
    public function add()
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $rules = [
            'style_num' => 'required|max_length[100]',
            'name_tw'   => 'required|max_length[255]',
            'name_en'   => 'required|max_length[255]',
        ];
        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $insert = [
            'year'             => $data['year'] ?? null,
            'style_num'        => trim((string) ($data['style_num'] ?? '')),
            'main_color'       => isset($data['main_color']) ? (int) $data['main_color'] : null,
            'category_id'      => $this->normalizeCategoryId($data['category_id'] ?? ''),
            'name_tw'          => trim((string) ($data['name_tw'] ?? '')),
            'name_en'          => trim((string) ($data['name_en'] ?? '')),
            'color'            => $this->normalizeColorJson($data['color'] ?? []),
            'label'            => $this->normalizeLabel($data['label'] ?? ''),
            'price'            => trim((string) ($data['price'] ?? '')),
            'size'             => trim((string) ($data['size'] ?? '')),
            'description'      => trim((string) ($data['description'] ?? '')),
            'version'          => trim((string) ($data['version'] ?? '')),
            'ingredient'       => trim((string) ($data['ingredient'] ?? '')),
            'washing'          => trim((string) ($data['washing'] ?? '')),
            'other'            => trim((string) ($data['other'] ?? '')),
            'content'          => trim((string) ($data['content'] ?? '')),
            'sort'             => isset($data['sort']) ? (int) $data['sort'] : 0,
        ];

        try {
            $id = $this->model->insert($insert);
            if (! $id) {
                return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                    'success' => false,
                    'message' => '新增失敗，請稍後再試',
                ]);
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => '新增成功',
                'data'    => ['id' => $id],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Products add failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 更新
     */
    public function update()
    {
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = isset($data['id']) ? (int) $data['id'] : 0;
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

        $update = [
            'year'             => array_key_exists('year', $data) ? ($data['year'] === '' || $data['year'] === null ? null : (int) $data['year']) : $row['year'],
            'style_num'        => array_key_exists('style_num', $data) ? trim((string) $data['style_num']) : $row['style_num'],
            'main_color'       => array_key_exists('main_color', $data) ? (int) $data['main_color'] : $row['main_color'],
            'category_id'      => array_key_exists('category_id', $data) ? $this->normalizeCategoryId($data['category_id']) : $row['category_id'],
            'name_tw'          => array_key_exists('name_tw', $data) ? trim((string) $data['name_tw']) : $row['name_tw'],
            'name_en'          => array_key_exists('name_en', $data) ? trim((string) $data['name_en']) : $row['name_en'],
            'color'            => array_key_exists('color', $data) ? $this->normalizeColorJson($data['color']) : $row['color'],
            'label'            => array_key_exists('label', $data) ? $this->normalizeLabel($data['label']) : $row['label'],
            'price'            => array_key_exists('price', $data) ? trim((string) $data['price']) : $row['price'],
            'size'             => array_key_exists('size', $data) ? trim((string) $data['size']) : $row['size'],
            'description'      => array_key_exists('description', $data) ? trim((string) $data['description']) : $row['description'],
            'version'          => array_key_exists('version', $data) ? trim((string) $data['version']) : $row['version'],
            'ingredient'       => array_key_exists('ingredient', $data) ? trim((string) $data['ingredient']) : $row['ingredient'],
            'washing'          => array_key_exists('washing', $data) ? trim((string) $data['washing']) : $row['washing'],
            'other'            => array_key_exists('other', $data) ? trim((string) $data['other']) : $row['other'],
            'content'          => array_key_exists('content', $data) ? trim((string) $data['content']) : $row['content'],
            'sort'             => array_key_exists('sort', $data) ? (int) $data['sort'] : $row['sort'],
        ];

        try {
            $this->model->update($id, $update);
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Products update failed: {message}', ['message' => $e->getMessage()]);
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
        $this->checkAuth();
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $id   = isset($data['id']) ? (int) $data['id'] : null;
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
            log_message('error', 'Products delete failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    private function normalizeCategoryId($value): string
    {
        if (is_array($value)) {
            $value = implode(',', array_map('intval', $value));
        }
        return trim((string) $value);
    }

    private function normalizeLabel($value): string
    {
        if (is_array($value)) {
            $value = implode(',', array_map('intval', $value));
        }
        $str = trim((string) $value);
        if (preg_match('/^\[.*\]$/', $str)) {
            $arr = json_decode($str, true);
            if (is_array($arr)) {
                return implode(',', array_map('intval', $arr));
            }
        }
        return $str;
    }

    private function normalizeColorJson($value): string
    {
        if (is_string($value)) {
            $dec = json_decode($value, true);
            if (is_array($dec)) {
                $value = $dec;
            } else {
                return '[]';
            }
        }
        if (! is_array($value)) {
            return '[]';
        }
        $out = [];
        foreach ($value as $item) {
            $colorId   = isset($item['color_id']) ? (int) $item['color_id'] : 0;
            $colorPic  = isset($item['color_pic']) ? trim((string) $item['color_pic']) : '';
            $out[] = ['color_id' => $colorId, 'color_pic' => $colorPic];
        }
        return json_encode($out, JSON_UNESCAPED_UNICODE);
    }
}
