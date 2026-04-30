<?php

namespace App\Services;

/**
 * Certainty Factor Engine
 * 
 * Implementasi metode Certainty Factor untuk sistem pakar diagnosa penyakit tanaman padi.
 * Mendukung:
 * - CF Single Rule (satu gejala untuk satu penyakit)
 * - CF Multiple Rule (beberapa gejala untuk satu penyakit)
 * - CF Combination (kombinasi beberapa CF dari berbagai gejala)
 * - Propagasi uncertainty dari user ke kesimpulan
 * 
 * Referensi:
 * - Shortliffe, E. H., & Buchanan, B. G. (1975). A model of inexact reasoning in medicine.
 * - Kusumadewi, S. (2006). Fuzzy Multi-Attribute Decision Making (FUZMADM).
 */
class CertaintyFactorEngine
{
    /**
     * Hitung Certainty Factor dari satu aturan tunggal
     * 
     * Rumus: CF(H,E) = CF(E) × CF(Rule)
     * Dimana:
     * - CF(E) = Certainty Factor evidence (gejala dari user)
     * - CF(Rule) = Certainty Factor rule (bobot pakar untuk gejala→penyakit)
     * 
     * @param float $cfEvidence Nilai keyakinan user terhadap gejala (0.0 - 1.0)
     * @param float $cfRule Nilai keyakinan pakar untuk hubungan gejala-penyakit (-1.0 - 1.0)
     * @return float Hasil CF single rule (-1.0 - 1.0)
     */
    public function calculateSingleRule(float $cfEvidence, float $cfRule): float
    {
        // Validasi input
        $cfEvidence = max(0.0, min(1.0, $cfEvidence));
        $cfRule = max(-1.0, min(1.0, $cfRule));
        
        return round($cfEvidence * $cfRule, 6);
    }

    /**
     * Kombinasikan dua nilai Certainty Factor
     * 
     * Rumus kombinasi:
     * - Jika CF1 > 0 dan CF2 > 0: CFcomb = CF1 + CF2 × (1 - CF1)
     * - Jika CF1 < 0 dan CF2 < 0: CFcomb = CF1 + CF2 × (1 + CF1)
     * - Jika berbeda tanda: CFcomb = (CF1 + CF2) / (1 - min(|CF1|, |CF2|))
     * 
     * @param float $cf1 Nilai CF pertama
     * @param float $cf2 Nilai CF kedua
     * @return float Hasil kombinasi CF (-1.0 - 1.0)
     */
    public function combineTwoCF(float $cf1, float $cf2): float
    {
        // Validasi input
        $cf1 = max(-1.0, min(1.0, $cf1));
        $cf2 = max(-1.0, min(1.0, $cf2));
        
        if ($cf1 > 0 && $cf2 > 0) {
            $cfComb = $cf1 + $cf2 * (1 - $cf1);
        } elseif ($cf1 < 0 && $cf2 < 0) {
            $cfComb = $cf1 + $cf2 * (1 + $cf1);
        } else {
            $minAbs = min(abs($cf1), abs($cf2));
            $denominator = 1 - $minAbs;
            
            // Hindari division by zero
            if ($denominator == 0) {
                $cfComb = 0;
            } else {
                $cfComb = ($cf1 + $cf2) / $denominator;
            }
        }
        
        return round($cfComb, 6);
    }

    /**
     * Kombinasikan multiple Certainty Factor dari berbagai gejala
     * 
     * Proses iteratif untuk menggabungkan semua CF dari gejala-gejala
     * yang terkait dengan satu penyakit.
     * 
     * @param array $cfValues Array nilai CF dari setiap gejala
     * @return float|null Hasil kombinasi akhir (null jika array kosong)
     */
    public function combineMultipleCF(array $cfValues): ?float
    {
        if (empty($cfValues)) {
            return null;
        }
        
        // Filter nilai valid
        $validCF = array_filter($cfValues, fn($cf) => $cf !== null && is_numeric($cf));
        
        if (empty($validCF)) {
            return null;
        }
        
        $cfResult = array_shift($validCF);
        
        foreach ($validCF as $cf) {
            $cfResult = $this->combineTwoCF($cfResult, $cf);
        }
        
        return $cfResult;
    }

    /**
     * Konversi nilai CF ke persentase keyakinan
     * 
     * @param float $cf Nilai Certainty Factor (-1.0 - 1.0)
     * @return float Persentase (0 - 100)
     */
    public function cfToPercentage(float $cf): float
    {
        $cf = max(-1.0, min(1.0, $cf));
        return round(($cf + 1) * 50, 2);
    }

    /**
     * Interpretasi nilai Certainty Factor
     * 
     * @param float $cf Nilai Certainty Factor
     * @return array Informasi interpretasi
     */
    public function interpretCF(float $cf): array
    {
        $cf = max(-1.0, min(1.0, $cf));
        $percentage = $this->cfToPercentage($cf);
        
        if ($cf >= 0.8) {
            $level = 'Sangat Yakin';
            $description = 'Bukti sangat kuat mendukung hipotesis';
        } elseif ($cf >= 0.6) {
            $level = 'Yakin';
            $description = 'Bukti kuat mendukung hipotesis';
        } elseif ($cf >= 0.4) {
            $level = 'Cukup Yakin';
            $description = 'Bukti cukup mendukung hipotesis';
        } elseif ($cf >= 0.2) {
            $level = 'Agak Yakin';
            $description = 'Bukti lemah mendukung hipotesis';
        } elseif ($cf >= 0) {
            $level = 'Tidak Yakin';
            $description = 'Bukti sangat lemah atau netral';
        } elseif ($cf >= -0.2) {
            $level = 'Agak Tidak Yakin';
            $description = 'Bukti lemah menentang hipotesis';
        } elseif ($cf >= -0.4) {
            $level = 'Cukup Tidak Yakin';
            $description = 'Bukti cukup menentang hipotesis';
        } elseif ($cf >= -0.6) {
            $level = 'Tidak Yakin';
            $description = 'Bukti kuat menentang hipotesis';
        } else {
            $level = 'Sangat Tidak Yakin';
            $description = 'Bukti sangat kuat menentang hipotesis';
        }
        
        return [
            'cf' => $cf,
            'percentage' => $percentage,
            'level' => $level,
            'description' => $description,
            'color_class' => $this->getColorClass($cf),
        ];
    }

    /**
     * Dapatkan class warna Bootstrap berdasarkan nilai CF
     */
    private function getColorClass(float $cf): string
    {
        if ($cf >= 0.8) return 'success';
        if ($cf >= 0.6) return 'success';
        if ($cf >= 0.4) return 'info';
        if ($cf >= 0.2) return 'info';
        if ($cf >= 0) return 'warning';
        if ($cf >= -0.4) return 'warning';
        return 'danger';
    }

    /**
     * Hitung CF untuk diagnosis lengkap
     * 
     * @param array $symptoms Data gejala dari user: ['id_gejala' => cf_user]
     * @param array $rules Data rules dari pakar: ['id_penyakit' => ['id_gejala' => cf_rule]]
     * @return array Hasil diagnosis dengan CF untuk setiap penyakit
     */
    public function diagnose(array $symptoms, array $rules): array
    {
        $results = [];
        
        foreach ($rules as $idPenyakit => $gejalaRules) {
            $cfValues = [];
            $detail = [];
            
            foreach ($gejalaRules as $idGejala => $cfRule) {
                // Cek apakah user memilih gejala ini
                if (!isset($symptoms[$idGejala])) {
                    continue;
                }
                
                $cfUser = $symptoms[$idGejala];
                $cfSingle = $this->calculateSingleRule($cfUser, $cfRule);
                $cfValues[] = $cfSingle;
                
                $detail[] = [
                    'id_gejala' => $idGejala,
                    'cf_user' => $cfUser,
                    'cf_rule' => $cfRule,
                    'cf_single' => $cfSingle,
                ];
            }
            
            if (!empty($cfValues)) {
                $cfFinal = $this->combineMultipleCF($cfValues);
                $interpretation = $this->interpretCF($cfFinal);
                
                $results[$idPenyakit] = [
                    'cf_final' => $cfFinal,
                    'percentage' => $interpretation['percentage'],
                    'level' => $interpretation['level'],
                    'description' => $interpretation['description'],
                    'symptom_count' => count($cfValues),
                    'detail' => $detail,
                ];
            }
        }
        
        // Urutkan berdasarkan CF tertinggi
        arsort($results);
        
        return $results;
    }
}
