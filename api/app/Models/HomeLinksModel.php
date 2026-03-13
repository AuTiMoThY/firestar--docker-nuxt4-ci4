<?php

namespace App\Models;

use CodeIgniter\Model;

class HomeLinksModel extends Model
{
    protected $table         = 'home_links';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['title', 'url', 'image_path', 'sort_order'];
    protected $useTimestamps = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /**
     * 取得所有連結（依 sort_order）
     */
    public function getList(): array
    {
        return $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
    }
}
