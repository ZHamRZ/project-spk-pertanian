<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Gejala extends Model
{
    protected $table    = 'gejala';
    protected $fillable = ['kode', 'nama_gejala'];

    public function penyakit(): BelongsToMany
    {
        return $this->belongsToMany(
            Penyakit::class,
            'penyakit_gejala',
            'id_gejala',
            'id_penyakit'
        )->withPivot('certainty_factor')
         ->withTimestamps();
    }
}
