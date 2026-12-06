<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'category', 'brand', 'color', 'storage', 'sale_price', 'stock_quantity', 'status',
        'description', 'image_url',
    ];

    protected function casts(): array
    {
        return ['sale_price' => 'decimal:2', 'stock_quantity' => 'integer'];
    }

    public function requiresImei(): bool
    {
        $category = mb_strtolower(trim($this->category ?? ''));

        return $category === '' || $category === 'điện thoại' || str_starts_with($category, 'điện thoại ')
            || in_array($category, ['smartphone', 'phone'], true);
    }
}
