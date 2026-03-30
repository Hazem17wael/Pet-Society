<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    // Your migration uses `UserID` and `TotalPrice` column names (case sensitive in DB schema).
    protected $fillable = [
        // Legacy mixed-case columns.
        'UserID',
        'TotalPrice',

        // Preferred snake_case columns.
        'user_id',
        'total_price',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function products()
    {
        // Kept for compatibility if you ever use it later, but your controller writes to `order_contents`.
        return $this->belongsToMany(Product::class, 'order_contents', 'order_id', 'product_id');
    }

    public function orderContents()
    {
        return $this->hasMany(OrderContent::class, 'order_id', 'id');
    }

    /**
     * SQLite is case-insensitive, but Eloquent attribute names are exact.
     * Fall back to legacy `UserID`/`TotalPrice` when snake_case columns
     * aren't present.
     */
    public function getUserIdAttribute($value): mixed
    {
        return $value ?? ($this->attributes['UserID'] ?? null);
    }

    public function getTotalPriceAttribute($value): mixed
    {
        return $value ?? ($this->attributes['TotalPrice'] ?? null);
    }
}
