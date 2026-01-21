<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresenceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'timezone',
        'check_in_start',
        'check_in_end',
        'check_out_start',
        'check_out_end',
        'late_threshold',
    ];
}
