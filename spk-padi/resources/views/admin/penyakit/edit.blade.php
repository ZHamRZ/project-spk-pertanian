@extends('layouts.app')

@section('title', 'Edit Penyakit')
@section('page-title', 'Edit Penyakit')

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Sync checkbox dengan select CF
    document.querySelectorAll('.gejala-checkbox').forEach((checkbox) => {
        const cfSelect = document.getElementById(`cf-${checkbox.value}`);
        const cfWrapper = document.getElementById(`cf-wrapper-${checkbox.value}`);
        
        const toggleCfSelect = () => {
            if (checkbox.checked) {
                cfWrapper.classList.remove('d-none', 'opacity-50');
                cfSelect.disabled = false;
            } else {
                cfWrapper.classList.add('d-none', 'opacity-50');
                cfSelect.disabled = true;
            }
        };
        
        toggleCfSelect();
        checkbox.addEventListener('change', toggleCfSelect);
    });
    
    // Helper untuk set CF preset
    window.setCfPreset = (value) => {
        document.querySelectorAll('.cf-select').forEach((select) => {
            if (!select.disabled) {
                select.value = value;
            }
        });
    };
});
</script>
@endpush

@section('content')
<div class="card">
    <div class="card-header">Form Edit Penyakit</div>
    <div class="card-body">
        <form action="{{ route('admin.penyakit.update', $penyakit) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Penyakit</label>
                    <input type="text" name="kode" value="{{ old('kode', $penyakit->kode) }}" readonly class="form-control @error('kode') is-invalid @enderror">
                    <div class="form-text">Kode disimpan otomatis oleh sistem dan tidak perlu diubah manual.</div>
                    @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama Penyakit</label>
                    <input type="text" name="nama" value="{{ old('nama', $penyakit->nama) }}" class="form-control @error('nama') is-invalid @enderror">
                    @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Gambar Penyakit</label>
                    <input type="file" name="gambar" class="form-control @error('gambar') is-invalid @enderror">
                    @error('gambar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($penyakit->gambar_url)
                    <img src="{{ $penyakit->gambar_url }}" alt="{{ $penyakit->nama }}" class="mt-2" style="width:96px;height:96px;object-fit:cover;border-radius:12px;">
                    @endif
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $penyakit->deskripsi) }}</textarea>
                    @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Gejala Terkait & Nilai Certainty Factor (CF Rule)</label>
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle"></i> 
                        <strong>CF Rule</strong> adalah tingkat keyakinan pakar bahwa gejala ini menunjukkan penyakit tersebut.
                        Nilai 0.8-1.0 = sangat yakin, 0.6-0.8 = yakin, 0.4-0.6 = cukup yakin, 0.2-0.4 = agak yakin.
                        <br>Pilih gejala yang relevan dan atur CF-nya. Gunakan tombol preset untuk mempercepat.
                    </div>
                    
                    <div class="mb-2">
                        <span class="small text-muted me-2">Setel CF preset:</span>
                        <button type="button" class="btn btn-sm btn-outline-success me-1" onclick="setCfPreset('1.0')">Sangat Yakin (1.0)</button>
                        <button type="button" class="btn btn-sm btn-outline-info me-1" onclick="setCfPreset('0.8')">Yakin (0.8)</button>
                        <button type="button" class="btn btn-sm btn-outline-warning me-1" onclick="setCfPreset('0.6')">Cukup Yakin (0.6)</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setCfPreset('0.4')">Agak Yakin (0.4)</button>
                    </div>
                    
                    <div class="row g-2">
                        @php($selected = old('gejala', $gejalaSelected))
                        @php($cfValues = old('cf_gejala', $penyakit->gejala->pluck('pivot.certainty_factor', 'id')->toArray()))
                        @foreach($gejala as $item)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border {{ in_array($item->id, $selected) ? 'border-success' : '' }}">
                                <div class="card-body p-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input gejala-checkbox" type="checkbox" name="gejala[]" value="{{ $item->id }}" id="gejala-{{ $item->id }}" {{ in_array($item->id, $selected) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="gejala-{{ $item->id }}">
                                            {{ $item->kode }}
                                        </label>
                                    </div>
                                    <div class="small text-muted mb-2">{{ Str::limit($item->nama_gejala, 50) }}</div>
                                    
                                    <div id="cf-wrapper-{{ $item->id }}" class="{{ in_array($item->id, $selected) ? '' : 'd-none opacity-50' }}">
                                        <label class="form-label small mb-1">CF Rule</label>
                                        <select name="cf_gejala[{{ $item->id }}]" id="cf-{{ $item->id }}" class="form-select form-select-sm cf-select" {{ !in_array($item->id, $selected) ? 'disabled' : '' }}>
                                            @foreach([0.2, 0.4, 0.6, 0.8, 1.0] as $cf)
                                            <option value="{{ $cf }}" {{ (float) ($cfValues[$item->id] ?? 0.8) === $cf ? 'selected' : '' }}>
                                                {{ number_format($cf, 1) }} - {{ $cf >= 0.8 ? 'Sangat Yakin' : ($cf >= 0.6 ? 'Yakin' : ($cf >= 0.4 ? 'Cukup Yakin' : 'Agak Yakin')) }}
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <a href="{{ route('admin.penyakit.index') }}" class="btn btn-outline-secondary">Kembali</a>
                <button type="submit" class="btn btn-spk">Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
