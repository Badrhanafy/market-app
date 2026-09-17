<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use App\Models\ProductLike;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'avatar',
        'city',
        'is_verified',
        'password_confirmation',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */


    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }
    public function productLikes(): HasMany
{
    return $this->hasMany(ProductLike::class);
}
public function buyerConversations()
{
    return $this->hasMany(
        Conversation::class,
        'buyer_id'
    );
}

public function sellerConversations()
{
    return $this->hasMany(
        Conversation::class,
        'seller_id'
    );
}

public function sentMessages()
{
    return $this->hasMany(
        Message::class,
        'sender_id'
    );
}
}