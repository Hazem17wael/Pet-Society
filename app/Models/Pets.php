<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pets extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        // Keep the legacy column for backward compatibility.
        'ownerID',
        'owner_id',
        'type',
        'breed',
        'gender',
        'birth_date',
        'file_path',
        'image_path',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }

    public function mate()
    {
        return $this->hasOne(mating::class, 'pet_id', 'id');
    }

    /**
     * SQLite doesn't support case-sensitive identifiers, so legacy `ownerID`
     * may be stored, while code reads `owner_id`.
     */
    public function getOwnerIdAttribute($value): mixed
    {
        return $value ?? ($this->attributes['ownerID'] ?? null);
    }
}
