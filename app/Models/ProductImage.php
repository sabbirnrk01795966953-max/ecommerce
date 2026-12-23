<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = ['product_id','path','source_url','oms_media_id','oms_media_checksum','alt_text','sort_order'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
