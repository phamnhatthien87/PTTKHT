<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warranty extends Model
{
    protected $fillable = ['code', 'invoice_id', 'customer_id', 'product_id', 'imei', 'started_at', 'ended_at', 'status', 'reason'];
    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Product::class); }
}
