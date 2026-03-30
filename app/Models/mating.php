<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class mating extends Model
{
    use HasFactory;

    protected $fillable = [
        'pet_id',  // Add any other attributes here that you want to allow mass assignment
    ];

    public function pet()
    {
        return $this->belongsTo(Pets::class);
    }
}
