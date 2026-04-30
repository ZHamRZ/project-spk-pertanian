<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penyakit extends Model
{
    use HasFactory;

    protected $table    = 'penyakit';
    protected $fillable = ['kode', 'nama', 'deskripsi', 'gambar'];

    public function gejala(): BelongsToMany
    {
        return $this->belongsToMany(
            Gejala::class,
            'penyakit_gejala',
            'id_penyakit',
            'id_gejala'
        )->withPivot('certainty_factor')
         ->withTimestamps();
    }

    public function ratingPupuk(): HasMany
    {
        return $this->hasMany(RatingPupuk::class, 'id_penyakit');
    }

    public function ratingPestisida(): HasMany
    {
        return $this->hasMany(RatingPestisida::class, 'id_penyakit');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'id_penyakit');
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? Storage::url($this->gambar) : null;
    }
}
