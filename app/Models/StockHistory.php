<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockHistory extends Model
{
    use HasFactory;

    protected $table = 'stock_histories';

    protected $fillable = [
        'product_id',
        'quantity',
        'type',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    /**
     * Get the product associated with this stock history log.
     *
     * @return BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who created this stock history log.
     *
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
