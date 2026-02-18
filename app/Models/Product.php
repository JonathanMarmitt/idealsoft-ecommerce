<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'category',
        'sku',
        'price_cents',
        'image_url',
        'image_alt',
        'dietary_tags',
        'allergens',
        'calories',
        'is_active',
    ];

    protected $casts = [
        'dietary_tags' => 'array',
        'allergens' => 'array',
        'is_active' => 'boolean',
    ];
}
