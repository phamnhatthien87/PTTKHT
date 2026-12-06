<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnRequest extends Model
{
    protected $table = 'returns';
    protected $fillable = ['code', 'invoice_id', 'customer_id', 'product_id', 'imei', 'type', 'refund_amount', 'status', 'reason'];
    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Product::class); }
}
