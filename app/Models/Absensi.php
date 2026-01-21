<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Absensi extends Model
{
    use HasFactory;

    // Table name per migration is 'absensi' (not the default pluralizer 'absensis')
    protected $table = 'absensi';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id', 'tanggal_absen', 'jam_masuk', 'jam_keluar'
    ];

    // Keep raw values from DB (DATE, TIME) to avoid ISO serialization in JSON

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
