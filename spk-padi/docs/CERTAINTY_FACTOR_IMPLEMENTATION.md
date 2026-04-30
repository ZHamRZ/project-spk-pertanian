# Implementasi Certainty Factor untuk Sistem Pakar Diagnosa Penyakit Padi

## Evaluasi Kode Sebelumnya

### ❌ Masalah pada Logika Lama

Kode sebelumnya menggunakan **metode pencocokan sederhana (simple matching)**:

```php
// LOGIKA LAMA - TIDAK SESUAI DENGAN CERTAINTY FACTOR
$jumlahCocok = count(array_intersect($idGejalaInput, $idGejalaPenyakit));
$persen = round($jumlahCocok / count($idGejalaPenyakit) * 100);
```

**Kelemahan:**
1. ❌ Tidak ada bobot keyakinan (certainty) untuk setiap gejala
2. ❌ Semua gejala dianggap sama penting (uniform weight)
3. ❌ Tidak ada konsep CF Rule dari pakar
4. ❌ Tidak ada propagasi uncertainty
5. ❌ Hasil hanya persentase kecocokan, bukan tingkat keyakinan
6. ❌ Tidak sesuai dengan standar aplikasi sistem pakar profesional

---

## ✅ Solusi Baru: Certainty Factor Engine

### 1. File Baru yang Dibuat

#### `app/Services/CertaintyFactorEngine.php`
Engine lengkap untuk perhitungan Certainty Factor dengan fitur:

- **Single Rule Calculation**: `CF(H,E) = CF(E) × CF(Rule)`
- **Combination of Multiple CF**: Menggabungkan CF dari berbagai gejala
- **Interpretation**: Konversi CF ke bahasa natural dan persentase
- **Professional-grade validation**: Input sanitization dan boundary checking

### 2. Migration Database Baru

#### `database/migrations/2026_04_15_000600_add_cf_columns_to_penyakit_gejala.php`

Menambahkan kolom `certainty_factor` pada tabel pivot `penyakit_gejala`:

```sql
ALTER TABLE penyakit_gejala 
ADD COLUMN certainty_factor DECIMAL(5,4) DEFAULT 0.8;
```

**Nilai CF Rule:**
- `0.8 - 1.0`: Keyakinan sangat kuat bahwa gejala mengindikasikan penyakit
- `0.6 - 0.8`: Keyakinan kuat
- `0.4 - 0.6`: Keyakinan moderat
- `0.2 - 0.4`: Keyakinan lemah
- `0.0 - 0.2`: Keyakinan sangat lemah
- `-1.0 - 0.0`: Gejala menentang diagnosis penyakit

### 3. Update Model

#### `app/Models/Penyakit.php` dan `app/Models/Gejala.php`

Menambahkan `withPivot('certainty_factor')` pada relasi belongsToMany.

### 4. Update Controller

#### `app/Http/Controllers/User/DiagnosisController.php`

**Perubahan utama:**

```php
// LOGIKA BARU - CERTAINTY FACTOR
public function identifikasi(Request $request)
{
    // 1. Siapkan symptoms dengan CF user (default 1.0)
    $symptomsWithCF = [];
    foreach ($idGejalaInput as $idGejala) {
        $cfUser = $request->input("cf_gejala.{$idGejala}", 1.0);
        $symptomsWithCF[$idGejala] = max(0.0, min(1.0, (float) $cfUser));
    }

    // 2. Ambil CF Rule dari database
    $penyakitList = Penyakit::with(['gejala' => function ($query) {
        $query->withPivot('certainty_factor');
    }])->get();

    // 3. Bangun struktur rules
    $rules = [];
    foreach ($penyakitList as $penyakit) {
        foreach ($penyakit->gejala as $gejala) {
            $cfRule = $gejala->pivot->certainty_factor ?? 0.8;
            $rules[$penyakit->id][$gejala->id] = $cfRule;
        }
    }

    // 4. Hitung menggunakan CF Engine
    $diagnosisResults = $this->cfEngine->diagnose($symptomsWithCF, $rules);
    
    // 5. Filter dan urutkan berdasarkan CF tertinggi
    $filteredResults = array_filter($diagnosisResults, 
        fn($result) => $result['cf_final'] > 0
    );
}
```

---

## Rumus Certainty Factor yang Diimplementasikan

### 1. Single Rule
```
CF(H,E) = CF(E) × CF(Rule)
```
- `CF(E)`: Keyakinan user terhadap gejala (0.0 - 1.0)
- `CF(Rule)`: Bobot pakar untuk hubungan gejala-penyakit (-1.0 - 1.0)

### 2. Combination of Two CF
```
Jika CF1 > 0 dan CF2 > 0:
  CFcomb = CF1 + CF2 × (1 - CF1)

Jika CF1 < 0 dan CF2 < 0:
  CFcomb = CF1 + CF2 × (1 + CF1)

Jika berbeda tanda:
  CFcomb = (CF1 + CF2) / (1 - min(|CF1|, |CF2|))
```

### 3. Multiple Combination
Iteratif menggabungkan semua CF dari gejala terkait.

### 4. Konversi ke Persentase
```
Percentage = (CF + 1) × 50
```

---

## Perbandingan: Sebelum vs Sesudah

| Aspek | Sebelum (Simple Matching) | Sesudah (Certainty Factor) |
|-------|--------------------------|---------------------------|
| **Metode** | Pencocokan biner (ya/tidak) | Reasoning dengan uncertainty |
| **Bobot Gejala** | Semua sama | Berbeda berdasarkan CF Rule |
| **Output** | Persentase kecocokan | Tingkat keyakinan (CF) |
| **Interpretasi** | "70% cocok" | "Yakin (CF: 0.6)" |
| **Standar Akademik** | ❌ Tidak sesuai | ✅ Sesuai literatur SPK |
| **Fleksibilitas** | Kaku | Dapat menangani ketidakpastian |

---

## Langkah Selanjutnya untuk Production

### 1. Update View (`resources/views/user/diagnosis/hasil.blade.php`)

Ganti tampilan persentase dengan CF interpretation:

```blade
@foreach($skorPenyakit as $item)
<div class="border rounded p-3 mb-3">
    <h5>{{ $item['penyakit']->nama }}</h5>
    
    <!-- Badge level keyakinan -->
    <span class="badge bg-{{ $item['color_class'] }}">
        {{ $item['level'] }}
    </span>
    
    <!-- Progress bar CF -->
    <div class="progress mb-2">
        <div class="progress-bar bg-{{ $item['color_class'] }}" 
             style="width: {{ $item['percentage'] }}%">
        </div>
    </div>
    
    <div class="small text-muted">
        Certainty Factor: {{ number_format($item['cf_final'], 4) }} 
        ({{ $item['percentage'] }}% keyakinan)
    </div>
    
    <!-- Detail perhitungan per gejala -->
    <div class="mt-3">
        <strong>Detail Perhitungan:</strong>
        <ul class="small">
        @foreach($item['detail'] as $detail)
            <li>
                Gejala: {{ $detail['id_gejala'] }} | 
                CF User: {{ $detail['cf_user'] }} | 
                CF Rule: {{ $detail['cf_rule'] }} | 
                CF Single: {{ $detail['cf_single'] }}
            </li>
        @endforeach
        </ul>
    </div>
</div>
@endforeach
```

### 2. Admin Panel untuk Input CF Rule

Buat halaman admin untuk mengatur CF Rule pada tabel `penyakit_gejala`.

### 3. Optional: Input CF User per Gejala

Tambahkan slider di form diagnosis untuk user memasukkan tingkat keyakinan mereka.

---

## Referensi Akademik

1. Shortliffe, E. H., & Buchanan, B. G. (1975). *A model of inexact reasoning in medicine*. Mathematical Biosciences.
2. Kusumadewi, S. (2006). *Fuzzy Multi-Attribute Decision Making (FUZMADM)*. Graha Ilmu.
3. Turban, E., Aronson, J. E., & Liang, T. P. (2005). *Decision Support Systems and Intelligent Systems*. Pearson.

---

## Kesimpulan

Implementasi Certainty Factor ini mengubah aplikasi dari sekadar **pencocokan gejala sederhana** menjadi **sistem pakar profesional** yang mampu:

✅ Menangani ketidakpastian (uncertainty)  
✅ Menggunakan bobot pakar untuk setiap hubungan gejala-penyakit  
✅ Memberikan interpretasi yang dapat dipahami user  
✅ Mengikuti standar akademik sistem pakar  
✅ Siap untuk pengembangan lebih lanjut (fuzzy logic, hybrid systems)

**Status**: Ready for production setelah testing dan update view.
