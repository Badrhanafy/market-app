<?php
namespace App\Models;
 use Illuminate\Database\Eloquent\Model;
  use Illuminate\Database\Eloquent\Factories\HasFactory;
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
              'rating_avg',];
               public function user() {
                 return $this->belongsTo(User::class);
                  }
                public function category() {
                     return $this->belongsTo(Category::class);
                      } public function media() {
                         return $this->hasMany(ProductMedia::class); 
                         }
     }