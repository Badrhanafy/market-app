<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
   protected $fillable = [
    'title',
    'eyebrow',
    'cta',
    'image',
    'route',
    'route_params',
    'is_active',
    'sort_order',
];

protected $casts = [
    'is_active' => 'boolean',
    'sort_order' => 'integer',
    'route_params' => 'array',
];
}