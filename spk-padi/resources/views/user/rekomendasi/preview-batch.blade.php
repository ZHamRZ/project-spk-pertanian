@extends('layouts.app')

@section('title', 'Hasil Rekomendasi')
@section('page-title', 'Hasil Rekomendasi')

@push('styles')
<style>
    .result-hero {
        background: linear-gradient(135deg, #ecfdf5 0%, #f8fafc 100%);
        border: 1px solid #bbf7d0;
        border-radius: 22px;
    }

    .analysis-card,
    .tech-card {
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        background: #fff;
        height: 100%;
    }

    .insight-chip {
        display: inline-flex;
        align-items: center;
        padding: .35rem .7rem;
        border-radius: 999px;
        background: #f0fdf4;
        color: #166534;
        border: 1px solid #bbf7d0;
        font-size: .82rem;
        font-weight: 600;
    }

    .tech-label {
        color: #64748b;
        font-size: .8rem;
        margin-bottom: .2rem;
    }

    .disease-title {
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1.2;
        color: #14532d;
        margin: 0;
    }
    
    /* Perbaikan layout detail */
    .detail-section {
        max-width: 100%;
        overflow-x: auto;
    }
    
    .tech-detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .detail-item {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1rem;
        border: 1px solid #e2e8f0;
    }
    
    .detail-item dt {
        font-size: 0.75rem;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.25rem;
    }
    
    .detail-item dd {
        font-size: 0.9rem;
        color: #1e293b;
        margin: 0;
        font-weight: 500;
    }
    
    .compact-table {
        font-size: 0.85rem;
    }
    
    .compact-table th,
    .compact-table td {
        padding: 0.5rem;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
@php($isPreview = $isPreview ?? true)
@guest
<div class="container py-4">
@endguest

<div class="result-hero p-4 p-lg-5 mb-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-8">
            <span class="badge bg-success-subtle text-success border border-success-subtle mb-3">Hasil Diagnosis</span>
            <h3 class="fw-bold mb-2">Solusi untuk penyakit yang Anda pilih</h3>
            <p class="text-muted mb-3">
                Halaman ini menampilkan rekomendasi pupuk dan pestisida terbaik untuk setiap penyakit yang dipilih agar Anda bisa melihat beberapa solusi sekaligus dalam satu layar.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <span class="insight-chip">{{ $hasilDiagnosa->count() }} penyakit dipilih</span>
                @if(data_get($hasilDiagnosa->first(), 'rekomendasi.preferensi_label'))
                <span class="insight-chip">Preferensi: {{ data_get($hasilDiagnosa->first(), 'rekomendasi.preferensi_label') }}</span>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bg-white rounded-4 p-4 h-100">
                <div class="tech-label">Ringkasan cepat</div>
                <div class="small text-muted mb-2">Gejala yang dipakai untuk seluruh hasil ini:</div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach(collect(data_get($hasilDiagnosa->first(), 'rekomendasi.preferensi_pengguna.gejala_terpilih', []))->take(4) as $gejala)
                    <span class="badge bg-light text-dark border">
                        {{ data_get($gejala, 'kode') ? data_get($gejala, 'kode') . ' - ' : '' }}{{ data_get($gejala, 'nama_gejala') }}
                    </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@if($isSavedBatch)
<div class="alert alert-success mb-4">
    Semua rekomendasi yang dipilih sudah dihitung dan disimpan ke riwayat akun Anda.
</div>
@else
<div class="alert alert-info mb-4">
    Anda sedang melihat hasil tanpa login. Hasil ini belum disimpan ke riwayat pribadi.
</div>
@endif

@foreach($hasilDiagnosa as $hasil)
@php($rekomendasi = $hasil['rekomendasi'])
@php($topPupuk = $rekomendasi->detailPupuk->first())
@php($topPestisida = $rekomendasi->detailPestisida->first())
@php($gejalaCocok = collect(data_get($rekomendasi, 'gejala_cocok', [])))

<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="small text-white-50">Solusi untuk penyakit</div>
            <h3 class="disease-title text-white">{{ $rekomendasi->penyakit->nama }}</h3>
        </div>
        <span class="badge text-bg-success">{{ $rekomendasi->penyakit->nama }}</span>
    </div>
    <div class="card-body">
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">Gejala yang Cocok</div>
                    <div class="card-body">
                        @if($gejalaCocok->isEmpty())
                        <div class="small text-muted">
                            Belum ada gejala yang cocok terpetakan untuk penyakit ini.
                        </div>
                        @else
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($gejalaCocok as $gejala)
                            <span class="badge rounded-pill bg-success-subtle text-success border">
                                {{ data_get($gejala, 'kode') ? data_get($gejala, 'kode') . ' - ' : '' }}{{ Str::limit(data_get($gejala, 'nama_gejala'), 25) }}
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">Rekomendasi Utama</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="analysis-card p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="badge bg-success">Pupuk Terbaik</span>
                                    </div>
                                    <div class="fw-bold mb-2">{{ $topPupuk->pupuk->nama ?? '-' }}</div>
                                    <div class="small text-muted mb-2">
                                        {{ optional($topPupuk?->pupuk)->efek_penggunaan
                                            ? Str::limit(optional($topPupuk->pupuk)->efek_penggunaan, 80)
                                            : 'Efek penggunaan belum diisi.' }}
                                    </div>
                                    <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#pupukDetail-{{ $loop->parent->index }}">
                                        Lihat Detail
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="analysis-card p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="badge bg-info">Pestisida Terbaik</span>
                                    </div>
                                    <div class="fw-bold mb-2">{{ $topPestisida->pestisida->nama ?? '-' }}</div>
                                    <div class="small text-muted mb-2">
                                        {{ optional($topPestisida?->pestisida)->efek_penggunaan
                                            ? Str::limit(optional($topPestisida->pestisida)->efek_penggunaan, 80)
                                            : 'Efek penggunaan belum diisi.' }}
                                    </div>
                                    <button class="btn btn-sm btn-outline-info" type="button" data-bs-toggle="collapse" data-bs-target="#pestisidaDetail-{{ $loop->parent->index }}">
                                        Lihat Detail
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Pupuk (Collapsible) -->
        <div class="collapse" id="pupukDetail-{{ $loop->index }}">
            <div class="card mb-4 border-success">
                <div class="card-header bg-success-subtle text-success fw-semibold">
                    <i class="bi bi-flower1"></i> Detail Teknis Pupuk: {{ $topPupuk->pupuk->nama ?? '-' }}
                </div>
                <div class="card-body">
                    <div class="tech-detail-grid">
                        <div class="detail-item">
                            <dt>Kandungan</dt>
                            <dd>{{ $topPupuk->pupuk->kandungan_detail ?: ($topPupuk->pupuk->kandungan ?: '-') }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Fungsi Utama</dt>
                            <dd>{{ $topPupuk->pupuk->fungsi_utama ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Takaran</dt>
                            <dd>{{ $topPupuk->pupuk->takaran ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Cara Aplikasi</dt>
                            <dd>{{ $topPupuk->pupuk->cara_aplikasi ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Jadwal Aplikasi</dt>
                            <dd>{{ $topPupuk->pupuk->jadwal_umur_aplikasi ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Frekuensi</dt>
                            <dd>{{ $topPupuk->pupuk->frekuensi_aplikasi ?: '-' }}</dd>
                        </div>
                    </div>
                    @if($topPupuk->pupuk->efek_penggunaan)
                    <div class="mt-3 p-3 bg-light rounded">
                        <strong>Efek Penggunaan:</strong>
                        <p class="mb-0">{{ $topPupuk->pupuk->efek_penggunaan }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Detail Pestisida (Collapsible) -->
        <div class="collapse" id="pestisidaDetail-{{ $loop->index }}">
            <div class="card mb-4 border-info">
                <div class="card-header bg-info-subtle text-info-emphasis fw-semibold">
                    <i class="bi bi-shield-check"></i> Detail Teknis Pestisida: {{ $topPestisida->pestisida->nama ?? '-' }}
                </div>
                <div class="card-body">
                    <div class="tech-detail-grid">
                        <div class="detail-item">
                            <dt>Bahan Aktif</dt>
                            <dd>{{ $topPestisida->pestisida->kandungan_detail ?: ($topPestisida->pestisida->bahan_aktif ?: '-') }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Fungsi</dt>
                            <dd>{{ $topPestisida->pestisida->fungsi ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Takaran/Dosis</dt>
                            <dd>{{ $topPestisida->pestisida->takaran ?: ($topPestisida->pestisida->dosis ?: '-') }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Cara Aplikasi</dt>
                            <dd>{{ $topPestisida->pestisida->cara_aplikasi ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Jadwal Aplikasi</dt>
                            <dd>{{ $topPestisida->pestisida->jadwal_umur_aplikasi ?: '-' }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt>Frekuensi</dt>
                            <dd>{{ $topPestisida->pestisida->frekuensi_aplikasi ?: '-' }}</dd>
                        </div>
                    </div>
                    @if($topPestisida->pestisida->efek_penggunaan)
                    <div class="mt-3 p-3 bg-light rounded">
                        <strong>Efek Penggunaan:</strong>
                        <p class="mb-0">{{ $topPestisida->pestisida->efek_penggunaan }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

<div class="d-flex flex-wrap gap-2">
    <a href="{{ route('user.diagnosis.index') }}" class="btn btn-outline-secondary">Kembali</a>
    @guest
    <a href="{{ route('login') }}" class="btn btn-outline-success">Login untuk Simpan Hasil</a>
    @endguest
    @if($hasilDiagnosa->count() === 1)
    <a href="{{ route('user.rekomendasi.preview.detail') }}" class="btn btn-outline-success">Detail Perhitungan SAW</a>
    @endif
    <a href="{{ route('user.diagnosis.index') }}" class="btn btn-spk">Diagnosis Lagi</a>
</div>

@guest
</div>
@endguest
@endsection
