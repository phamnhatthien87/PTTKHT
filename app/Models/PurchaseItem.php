<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $fillable = ['purchase_order_id', 'product_id', 'quantity', 'unit_cost', 'amount'];
}
