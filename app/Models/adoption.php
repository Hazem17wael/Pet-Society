<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class adoption extends Model
{
    use HasFactory;

    public function user()
    {
        // Legacy column: ownerID, new column: owner_id
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }

    /**
     * SQLite is case-insensitive for identifiers, but attribute keys
     * are exact. Fall back when `owner_id` column wasn't added.
     */
    public function getOwnerIdAttribute($value): mixed
    {
        return $value ?? ($this->attributes['ownerID'] ?? null);
    }
}

