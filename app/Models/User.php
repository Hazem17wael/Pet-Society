<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable,HasApiTokens,HasFactory;
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function Pets()
    {
        $foreignKey = DB::getDriverName() === 'sqlite' ? 'ownerID' : 'owner_id';
        return $this->hasMany(Pets::class, $foreignKey);
    }

    public function adoption()
    {
        $foreignKey = DB::getDriverName() === 'sqlite' ? 'ownerID' : 'owner_id';
        return $this->hasMany(adoption::class, $foreignKey);
    }

    public function Order()
    {
        return $this->hasMany(Order::class);
    }

    public function friends()
    {
        return $this->belongsToMany(User::class, 'fun_mates', 'user_id', 'funmate_id');
    }

    public function friendsOf()
    {
        return $this->belongsToMany(User::class, 'fun_mates', 'funmate_id', 'user_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'likes', 'liker_id', 'liked_id');
    }

    public function likedBy()
    {
        return $this->belongsToMany(User::class, 'likes', 'liked_id', 'liker_id');
    }

    public function mutualLikes()
    {
        return $this->likes()->whereHas('likedBy', function ($query) {
            $query->where('liker_id', $this->id);
        });
    }

}
