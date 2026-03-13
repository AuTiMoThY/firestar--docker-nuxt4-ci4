<?php

namespace App\Controllers;

use App\Models\AppProductsColorModel;
use CodeIgniter\HTTP\ResponseInterface;

class AppProductsColorController extends BaseController
{
    protected AppProductsColorModel $model;

    public function __construct()
    {
        $this->model = new AppProductsColorModel();
    }

    /**
     * 取得列表，支援款號關鍵字與排序
     */
    public function get()
    {
        $searchStyleNum = trim((string) ($this->request->getGet('searchStyleNum') ?? ''));
        $searchCNo      = trim((string) ($this->request->getGet('searchCNo') ?? ''));
        $sortby         = trim((string) ($this->request->getGet('sortby') ?? ''));

        try {
            $list = $this->model->getList($searchStyleNum, $sortby, $searchCNo);

            helper('url');
            foreach ($list as &$row) {
                $row['pic_url'] = '';
                if (! empty($row['c_pic'])) {
                    $row['pic_url'] = base_url('uploads/color/' . $row['c_pic']);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsColor get failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '取得列表失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 新增一筆（c_pic 為已上傳至 uploads/color/ 的檔名）
     */
    public function add()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $rules = [
            'c_no'       => 'required|max_length[10]',
            'c_stylenum' => 'required|max_length[20]',
            'c_name'     => 'required|min_length[1]|max_length[100]',
            'c_pic'      => 'permit_empty|max_length[255]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $cNo       = trim((string) ($data['c_no'] ?? ''));
        $cStylenum = trim((string) ($data['c_stylenum'] ?? ''));
        $cName     = trim((string) ($data['c_name'] ?? ''));
        $cPic      = trim((string) ($data['c_pic'] ?? ''));

        try {
            $insertId = $this->model->insert([
                'c_no'       => $cNo,
                'c_stylenum' => $cStylenum,
                'c_name'     => $cName,
                'c_pic'      => $cPic,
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
                'data'    => ['c_id' => $insertId],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsColor add failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '新增失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }

    /**
     * 更新（c_pic 選填，有送才更新）
     */
    public function update()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $cId  = $data['c_id'] ?? $data['id'] ?? null;

        if (! $cId) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 c_id',
            ]);
        }

        $row = $this->model->find($cId);
        if (! $row) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '該筆資料不存在',
            ]);
        }

        $rules = [
            'c_no'       => 'permit_empty|max_length[10]',
            'c_stylenum' => 'permit_empty|max_length[20]',
            'c_name'     => 'permit_empty|min_length[1]|max_length[100]',
            'c_pic'      => 'permit_empty|max_length[255]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_UNPROCESSABLE_ENTITY)->setJSON([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $update = [];
        if (array_key_exists('c_no', $data)) {
            $update['c_no'] = trim((string) $data['c_no']);
        }
        if (array_key_exists('c_stylenum', $data)) {
            $update['c_stylenum'] = trim((string) $data['c_stylenum']);
        }
        if (array_key_exists('c_name', $data)) {
            $update['c_name'] = trim((string) $data['c_name']);
        }
        if (array_key_exists('c_pic', $data)) {
            $update['c_pic'] = trim((string) $data['c_pic']);
        }

        if (empty($update)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => '無需更新',
            ]);
        }

        try {
            $this->model->update($cId, $update);
            return $this->response->setJSON([
                'success' => true,
                'message' => '更新成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsColor update failed: {message}', ['message' => $e->getMessage()]);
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
        $cId  = $data['c_id'] ?? $data['id'] ?? null;

        if (! $cId) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '缺少 c_id',
            ]);
        }

        $row = $this->model->find($cId);
        if (! $row) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)->setJSON([
                'success' => false,
                'message' => '該筆資料不存在',
            ]);
        }

        try {
            $this->model->delete($cId);
            return $this->response->setJSON([
                'success' => true,
                'message' => '刪除成功',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ProductsColor delete failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '刪除失敗，請稍後再試',
                'error'   => ENVIRONMENT !== 'production' ? $e->getMessage() : null,
            ]);
        }
    }
}
