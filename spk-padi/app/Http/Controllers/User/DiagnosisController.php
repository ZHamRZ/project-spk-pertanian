<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Gejala;
use App\Models\Kriteria;
use App\Models\Penyakit;
use App\Services\CertaintyFactorEngine;
use App\Services\SAWService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\Database\Eloquent\Collection;

class DiagnosisController extends Controller
{
    public function __construct(
        private SAWService $saw,
        private CertaintyFactorEngine $cfEngine
    ) {}

    public function index()
    {
        $gejala = Gejala::orderBy('kode')->get();

        return view('user.diagnosis.index', compact('gejala'));
    }

    /**
     * Proses identifikasi gejala menggunakan metode Certainty Factor
     * 
     * Logika profesional:
     * 1. User memilih gejala yang dialami (dengan optional CF user jika diimplementasikan)
     * 2. Sistem menghitung CF untuk setiap penyakit berdasarkan:
     *    - CF Evidence (keyakinan user terhadap gejala)
     *    - CF Rule (bobot pakar untuk hubungan gejala-penyakit)
     * 3. Kombinasi multiple CF dari berbagai gejala untuk satu penyakit
     * 4. Ranking penyakit berdasarkan CF final tertinggi
     * 5. Terapkan threshold minimum untuk hasil yang lebih akurat
     */
    public function identifikasi(Request $request)
    {
        $request->validate([
            'gejala' => 'required|array|min:1',
            'gejala.*' => 'exists:gejala,id',
            // Input CF per gejala dari user (opsional, default 1.0)
            'cf_gejala' => 'nullable|array',
            'cf_gejala.*' => 'numeric|min:0|max:1',
        ], [
            'gejala.required' => 'Pilih minimal 1 gejala yang dialami tanaman.',
            'gejala.min' => 'Pilih minimal 1 gejala yang dialami tanaman.',
        ]);

        $idGejalaInput = $request->gejala;
        
        // Bangun struktur CF User dengan validasi
        // Jika user tidak input CF spesifik, default 1.0 (yakin 100%)
        $symptomsWithCF = [];
        foreach ($idGejalaInput as $idGejala) {
            // Ambil CF dari input user, default 1.0 jika tidak ada
            $cfUser = $request->input("cf_gejala.{$idGejala}", 1.0);
            $symptomsWithCF[$idGejala] = max(0.0, min(1.0, (float) $cfUser));
        }

        // Ambil semua penyakit dengan relasi gejala termasuk CF Rule
        $penyakitList = Penyakit::with(['gejala' => function ($query) {
            $query->withPivot('certainty_factor');
        }])->get();

        // Bangun struktur rules untuk CF Engine
        // Format: ['id_penyakit' => ['id_gejala' => cf_rule]]
        $rules = [];
        foreach ($penyakitList as $penyakit) {
            $rules[$penyakit->id] = [];
            foreach ($penyakit->gejala as $gejala) {
                // Ambil CF Rule dari pivot table, default 0.8 jika tidak ada
                $cfRule = $gejala->pivot->certainty_factor ?? 0.8;
                $rules[$penyakit->id][$gejala->id] = $cfRule;
            }
        }

        // Hitung CF untuk diagnosis
        $diagnosisResults = $this->cfEngine->diagnose($symptomsWithCF, $rules);

        // Filter hanya penyakit dengan CF > threshold minimum (ada keyakinan positif yang signifikan)
        $thresholdMinimum = 0.2;
        $filteredResults = array_filter($diagnosisResults, fn($result) => $result['cf_final'] >= $thresholdMinimum);

        if (empty($filteredResults)) {
            return back()
                ->withInput()
                ->with('error', 'Penyakit tidak ditemukan berdasarkan gejala yang dipilih dengan tingkat keyakinan yang cukup. Coba tambahkan gejala lain atau konsultasikan dengan pakar pertanian.');
        }

        // Siapkan data untuk ditampilkan
        $skorPenyakit = [];
        
        foreach ($filteredResults as $idPenyakit => $result) {
            $penyakit = $penyakitList->firstWhere('id', $idPenyakit);
            
            $skorPenyakit[] = [
                'penyakit' => $penyakit,
                'cf_final' => $result['cf_final'],
                'percentage' => $result['percentage'],
                'level' => $result['level'],
                'description' => $result['description'],
                'color_class' => $this->cfEngine->interpretCF($result['cf_final'])['color_class'],
                'symptom_count' => $result['symptom_count'],
                'total_symptoms' => count($rules[$idPenyakit]),
                'detail' => $result['detail'],
                // Data untuk view (konsistensi nama variabel)
                'persen' => round($result['percentage'], 1),
                'cocok' => $result['symptom_count'],
                'total' => count($rules[$idPenyakit]),
            ];
        }

        // Urutkan berdasarkan CF tertinggi
        usort($skorPenyakit, fn($a, $b) => $b['cf_final'] <=> $a['cf_final']);

        $gejalaInput = Gejala::whereIn('id', $idGejalaInput)->get();
        $kriteria = Kriteria::orderBy('kode')->get();
        $presetPreferensi = $this->saw->getPreferencePresets();

        return view('user.diagnosis.hasil', compact('skorPenyakit', 'gejalaInput', 'kriteria', 'presetPreferensi'));
    }

    public function proses(Request $request)
    {
        $request->validate([
            'id_penyakit' => 'required|array|min:1',
            'id_penyakit.*' => 'exists:penyakit,id',
            'gejala_terpilih' => 'required|array|min:1',
            'gejala_terpilih.*' => 'exists:gejala,id',
            'preferensi_tipe' => 'required|string|in:seimbang,efektif,hemat,aman,custom',
            'preferensi_alasan' => 'nullable|string|max:150',
            'preferensi_catatan' => 'nullable|string|max:500',
            'preferensi_kriteria' => 'nullable|array',
            'preferensi_kriteria.*' => 'nullable|integer|min:1|max:5',
            // Validasi untuk CF diagnosis (opsional, jika disimpan ke riwayat)
            'cf_diagnosis' => 'nullable|array',
            'cf_diagnosis.*' => 'nullable|numeric|min:-1|max:1',
        ]);

        // Ambil data gejala yang dipilih user
        $gejalaTerpilih = Gejala::whereIn('id', $request->input('gejala_terpilih', []))
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama_gejala'])
            ->map(fn($item) => [
                'id' => $item->id,
                'kode' => $item->kode,
                'nama_gejala' => $item->nama_gejala,
            ])
            ->values()
            ->all();

        // Bangun struktur preferensi pengguna
        $preferensi = [
            'preset' => $request->preferensi_tipe,
            'alasan' => $request->preferensi_alasan,
            'catatan' => $request->preferensi_catatan,
            'gejala_terpilih' => $gejalaTerpilih,
            'kriteria' => $request->input('preferensi_kriteria', []),
        ];

        $presets = $this->saw->getPreferencePresets();
        $idPenyakitList = collect($request->input('id_penyakit', []))
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        try {
            $penyakitList = Penyakit::whereIn('id', $idPenyakitList)->get()->keyBy('id');
            $payloadItems = [];

            foreach ($idPenyakitList as $idPenyakit) {
                $penyakit = $penyakitList->get($idPenyakit);
                
                // Preview perhitungan SAW dengan preferensi pengguna
                $preview = $this->saw->preview($idPenyakit, $preferensi);
                
                // Hitung dan simpan rekomendasi jika user login
                $rekomendasi = Auth::check()
                    ? $this->saw->hitung(Auth::id(), $idPenyakit, $preferensi)
                    : null;

                $payloadItems[] = [
                    'rekomendasi_id' => $rekomendasi?->id,
                    'penyakit_id' => $penyakit->id,
                    'penyakit_nama' => $penyakit->nama,
                    'preferensi_label' => $presets[$request->preferensi_tipe]['label'] ?? Str::headline($request->preferensi_tipe),
                    'preferensi_pengguna' => [
                        'alasan' => $request->preferensi_alasan,
                        'catatan' => $request->preferensi_catatan,
                        'gejala_terpilih' => $gejalaTerpilih,
                        'kriteria' => $preferensi['kriteria'],
                    ],
                    'preview' => $preview,
                ];
            }

            // Simpan ke session untuk guest atau langsung redirect
            session([
                'guest_rekomendasi' => [
                    'mode' => Auth::check() ? 'saved' : 'preview',
                    'items' => $payloadItems,
                ],
            ]);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('user.rekomendasi.preview')
            ->with('success', Auth::check()
                ? 'Semua rekomendasi berhasil dihitung dan disimpan ke riwayat.'
                : 'Rekomendasi berhasil dihitung. Login hanya diperlukan jika Anda ingin menyimpan hasil diagnosis.');
    }
}
