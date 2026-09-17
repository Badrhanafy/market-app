<?php
namespace App\Models;
 use Illuminate\Database\Eloquent\Model;
  use Illuminate\Database\Eloquent\Factories\HasFactory;
  use Illuminate\Database\Eloquent\Relations\HasMany;
   class Product extends Model {
     use HasFactory;
      protected $fillable =
       [ 'user_id',
        'category_id',
        'name', 
        'description',
         'price', 
         'condition',
          'city',
           'status',
            'views_count',
             'likes_count',
              'rating_avg',
               'latitude',
    'longitude',];
               public function user() {
                 return $this->belongsTo(User::class);
                  }
                public function category() {
                     return $this->belongsTo(Category::class);
                      } public function media() {
                         return $this->hasMany(ProductMedia::class); 
                         }
      public function likes(): HasMany
{
    return $this->hasMany(ProductLike::class);
}
// Optional: quick "did this user like it?" helper
public function isLikedBy($userId)
{
    if (!$userId) return false;
    return $this->likes()->where('user_id', $userId)->exists();
}
protected $casts = [
    'latitude' => 'float',
    'longitude' => 'float',
];
     }