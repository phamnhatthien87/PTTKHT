<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrder extends Model
{
    protected $fillable = ['code', 'supplier_id', 'created_by', 'received_at', 'total_amount', 'status'];
    public function items(): HasMany { return $this->hasMany(PurchaseItem::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
}
