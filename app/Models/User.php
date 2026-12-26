<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use App\Models\UserReport;
use App\Models\ProductLike;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'google_id',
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
   protected $appends = ['avatar_url'];
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }
public function getAvatarUrlAttribute()
{
    return $this->avatar
        ? asset('storage/' . $this->avatar)
        : null;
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

public function submittedReports(): HasMany
{
    return $this->hasMany(UserReport::class, 'reporter_id');
}

public function receivedReports(): HasMany
{
    return $this->hasMany(UserReport::class, 'reported_user_id');
}

public function reviewedReports(): HasMany
{
    return $this->hasMany(UserReport::class, 'reviewed_by');
}

public function givenRatings(): HasMany
{
    return $this->hasMany(UserRating::class, 'rater_id');
}

public function receivedRatings(): HasMany
{
    return $this->hasMany(UserRating::class, 'rated_user_id');
}

public function devices(): HasMany
{
    return $this->hasMany(UserDevice::class);
}
}