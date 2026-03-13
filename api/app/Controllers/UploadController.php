<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class UploadController extends BaseController
{
    /**
     * 取得安全之儲存檔名（使用原檔名，僅保留 basename 與安全字元；若重複則加序號）
     */
    private function getSafeOriginalName(\CodeIgniter\HTTP\Files\UploadedFile $file, string $uploadPath): string
    {
        $original = $file->getClientName();
        $base = $original !== '' ? basename($original) : '';
        $base = preg_replace('/[^\w\-\.]/u', '_', $base);
        $base = trim($base, '._');
        if ($base === '') {
            return $file->getRandomName();
        }
        $path = $uploadPath . DIRECTORY_SEPARATOR . $base;
        if (! is_file($path)) {
            return $base;
        }
        $ext = pathinfo($base, PATHINFO_EXTENSION);
        $name = pathinfo($base, PATHINFO_FILENAME);
        $i = 1;
        do {
            $candidate = $ext !== '' ? $name . '_' . $i . '.' . $ext : $name . '_' . $i;
            $path = $uploadPath . DIRECTORY_SEPARATOR . $candidate;
            $i++;
        } while (is_file($path));
        return $candidate;
    }

    /**
     * 圖片上傳
     */
    public function image()
    {
        helper(['url']);

        $file = $this->request->getFile('image');

        if (!$file || !$file->isValid()) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '未取得有效的檔案'
                ]);
        }

        // 檢查檔案大小（5MB）
        $maxSize = 5 * 1024 * 1024;
        if ($file->getSize() > $maxSize) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案大小超出限制 (5MB)'
                ]);
        }

        // 檢查副檔名與 MIME
        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml'
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案格式不支援，僅允許 JPG/PNG/GIF/WebP/SVG'
                ]);
        }

        $uploadPath = FCPATH . 'uploads';


        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '無法建立上傳目錄'
                ]);
        }

        $newName = $this->getSafeOriginalName($file, $uploadPath);

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $th) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案儲存失敗'
                ]);
        }

        $url = base_url('uploads/' . $newName);

        return $this->response->setJSON([
            'success' => true,
            'url' => $url
        ]);
    }

    /**
     * 顏色圖片上傳（存至 uploads/color/，供產品顏色管理使用）
     */
    public function color()
    {
        $file = $this->request->getFile('image');
        if (!$file || !$file->isValid()) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '未取得有效的檔案'
                ]);
        }

        $maxSize = 5 * 1024 * 1024;
        if ($file->getSize() > $maxSize) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案大小超出限制 (5MB)'
                ]);
        }

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml'
        ];
        if (!in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案格式不支援，僅允許 JPG/PNG/GIF/WebP/SVG'
                ]);
        }

        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'color';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '無法建立上傳目錄'
                ]);
        }

        $newName = $this->getSafeOriginalName($file, $uploadPath);
        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $th) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案儲存失敗'
                ]);
        }

        $url = base_url('uploads/color/' . $newName);
        return $this->response->setJSON([
            'success'  => true,
            'url'      => $url,
            'filename' => $newName,
        ]);
    }

    /**
     * 商品標示圖片上傳（存至 uploads/label/，供商品標示管理使用）
     */
    public function label()
    {
        $file = $this->request->getFile('image');
        if (!$file || !$file->isValid()) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '未取得有效的檔案'
                ]);
        }

        $maxSize = 5 * 1024 * 1024;
        if ($file->getSize() > $maxSize) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案大小超出限制 (5MB)'
                ]);
        }

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml'
        ];
        if (!in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案格式不支援，僅允許 JPG/PNG/GIF/WebP/SVG'
                ]);
        }

        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'label';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '無法建立上傳目錄'
                ]);
        }

        $newName = $this->getSafeOriginalName($file, $uploadPath);
        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $th) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案儲存失敗'
                ]);
        }

        $url = base_url('uploads/label/' . $newName);
        return $this->response->setJSON([
            'success'  => true,
            'url'      => $url,
            'filename' => $newName,
        ]);
    }

    /**
     * 商品圖片上傳（存至 uploads/products/，供商品管理使用）
     */
    public function products()
    {
        $file = $this->request->getFile('image');
        if (! $file || ! $file->isValid()) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '未取得有效的檔案',
                ]);
        }
        $maxSize = 5 * 1024 * 1024;
        if ($file->getSize() > $maxSize) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案大小超出限制 (5MB)',
                ]);
        }
        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml',
        ];
        if (! in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案格式不支援，僅允許 JPG/PNG/GIF/WebP/SVG',
                ]);
        }
        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '無法建立上傳目錄',
                ]);
        }
        $newName = $this->getSafeOriginalName($file, $uploadPath);
        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $th) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)
                ->setJSON([
                    'success' => false,
                    'message' => '檔案儲存失敗',
                ]);
        }
        $url = base_url('uploads/products/' . $newName);
        return $this->response->setJSON([
            'success'  => true,
            'url'      => $url,
            'filename' => $newName,
        ]);
    }

    /**
     * Banner 圖片上傳（存至 uploads/banner/）
     */
    public function banner()
    {
        return $this->uploadToFolder('banner');
    }

    /**
     * 首頁連結圖片上傳（存至 uploads/home_links/）
     */
    public function homeLinks()
    {
        return $this->uploadToFolder('home_links');
    }

    /**
     * 精選商品圖片上傳（存至 uploads/featured/）
     */
    public function featured()
    {
        return $this->uploadToFolder('featured');
    }

    /**
     * 首頁最新商品圖片上傳（存至 uploads/home_new_pdt/）
     */
    public function homeNewPdt()
    {
        return $this->uploadToFolder('home_new_pdt');
    }

    /**
     * 自行車系列圖片上傳（存至 uploads/bicycle/）
     */
    public function bicycle()
    {
        return $this->uploadToFolder('bicycle');
    }

    /**
     * 頁面內容圖片上傳（存至 uploads/pages/，供關於我們、法律聲明、FAQ 等 TiptapEditor 使用）
     */
    public function pages()
    {
        return $this->uploadToFolder('pages');
    }

    /**
     * 通用：上傳圖片到指定子目錄
     */
    private function uploadToFolder(string $subDir): \CodeIgniter\HTTP\ResponseInterface
    {
        $file = $this->request->getFile('image');
        if (! $file || ! $file->isValid()) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '未取得有效的檔案',
            ]);
        }
        $maxSize = 5 * 1024 * 1024;
        if ($file->getSize() > $maxSize) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '檔案大小超出限制 (5MB)',
            ]);
        }
        $allowedMimeTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml',
        ];
        if (! in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)->setJSON([
                'success' => false,
                'message' => '檔案格式不支援，僅允許 JPG/PNG/GIF/WebP/SVG',
            ]);
        }
        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $subDir;
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true)) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '無法建立上傳目錄',
            ]);
        }
        $newName = $this->getSafeOriginalName($file, $uploadPath);
        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $th) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR)->setJSON([
                'success' => false,
                'message' => '檔案儲存失敗',
            ]);
        }
        $url = base_url('uploads/' . $subDir . '/' . $newName);
        return $this->response->setJSON([
            'success'  => true,
            'url'      => $url,
            'filename' => $newName,
        ]);
    }
}
