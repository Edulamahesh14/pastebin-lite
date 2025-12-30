<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Import extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id','filename','status','total','success_count','failed_count','errors'
    ];

    protected $casts = [
        'errors' => 'array'
    ];
}
