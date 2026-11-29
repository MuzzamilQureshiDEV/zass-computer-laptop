<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalog;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use FlushesCatalog, HasSlug;

    protected $fillable = ['title', 'slug', 'content', 'is_active', 'show_in_footer'];

    protected $casts = ['is_active' => 'bool', 'show_in_footer' => 'bool'];
}
