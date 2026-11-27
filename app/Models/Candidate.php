<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Candidate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'current_role',
        'linkedin',
        'resume',
        'city',
        'country',
        'avatar',
        'status',
        'notes',
    ];

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
