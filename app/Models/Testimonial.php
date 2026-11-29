<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalog;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use FlushesCatalog;

    protected $fillable = ['name', 'city', 'text', 'rating', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'bool'];
}
