<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SelectedPhoto extends Model
{
    protected $fillable = ['name', 'email', 'selected_images'];

    protected $casts = [
        'selected_images' => 'array'
    ];
}
