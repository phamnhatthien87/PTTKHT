<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryCheck extends Model
{
    protected $fillable = ['code', 'product_id', 'created_by', 'system_quantity', 'actual_quantity', 'difference', 'status', 'note'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
