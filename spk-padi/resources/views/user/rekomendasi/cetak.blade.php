<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekomendasi - {{ $rekomendasi->penyakit->nama ?? 'SPK Padi' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            color: #222; 
            padding: 20px;
            background: #fff;
            line-height: 1.6;
        }
        .container { max-width: 900px; margin: 0 auto; }
        
        /* Header */
        .header { 
            text-align: center; 
            border-bottom: 3px solid #16a34a; 
            padding-bottom: 15px; 
            margin-bottom: 25px;
        }
        .header h1 { 
            color: #16a34a; 
            font-size: 24px; 
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header p { color: #666; font-size: 13px; }
        
        /* Info Section */
        .info-section {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        .info-item { font-size: 13px; }
        .info-item strong { color: #166534; }
        
        /* Disease Section */
        .disease-section {
            background: #fef3c7;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .disease-header {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 10px;
        }
        .disease-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #f59e0b;
            flex-shrink: 0;
        }
        .disease-image-placeholder {
            width: 100px;
            height: 100px;
            background: #fef3c7;
            border: 2px dashed #f59e0b;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #92400e;
            font-size: 30px;
            flex-shrink: 0;
        }
        .disease-title {
            font-size: 18px;
            font-weight: bold;
            color: #92400e;
            margin-bottom: 5px;
        }
        .disease-desc {
            font-size: 12px;
            color: #78350f;
            line-height: 1.5;
        }
        
        /* Symptoms Section */
        .symptoms-section {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 15px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #bfdbfe;
        }
        .symptoms-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .symptom-badge {
            background: #dbeafe;
            color: #1e40af;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid #bfdbfe;
        }
        
        /* Tables */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 15px 0;
            font-size: 12px;
        }
        th { 
            background: #16a34a; 
            color: white; 
            padding: 10px 8px; 
            text-align: left; 
            font-weight: 600;
            font-size: 12px;
        }
        td { 
            border: 1px solid #d1d5db; 
            padding: 8px; 
            vertical-align: top;
            font-size: 11px;
        }
        tr:nth-child(even) { background: #f9fafb; }
        tr:hover { background: #f0fdf4; }
        
        /* Product Card in Table */
        .product-cell {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .product-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            flex-shrink: 0;
        }
        .product-thumb-placeholder {
            width: 50px;
            height: 50px;
            background: #f3f4f6;
            border: 1px dashed #9ca3af;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
            font-size: 18px;
            flex-shrink: 0;
        }
        .product-info { flex: 1; }
        .product-name { font-weight: 600; color: #1f2937; margin-bottom: 3px; font-size: 11px; }
        .product-code { font-size: 10px; color: #6b7280; }
        
        /* Score Badge */
        .score-badge {
            background: #16a34a;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
        }
        .rank-badge {
            background: #f59e0b;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
            min-width: 20px;
            text-align: center;
        }
        
        /* Section */
        .section { margin-top: 20px; }
        .section h3 { 
            color: #16a34a; 
            font-size: 16px; 
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #bbf7d0;
        }
        
        /* Footer */
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }
        
        /* Print specific */
        @media print {
            body { padding: 10px; }
            .no-print { display: none; }
            .container { max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🌾 Laporan Rekomendasi Pupuk & Pestisida</h1>
            <p>Sistem Pakar Diagnosa Penyakit Padi</p>
        </div>
        
        <!-- Info Pengguna -->
        <div class="info-section">
            <div class="info-grid">
                <div class="info-item"><strong>Nama Pengguna:</strong> {{ $rekomendasi->user->nama ?? '-' }}</div>
                <div class="info-item"><strong>Tanggal Diagnosis:</strong> {{ optional($rekomendasi->created_at)->format('d F Y, H:i') }} WIB</div>
                <div class="info-item"><strong>Preferensi:</strong> {{ $rekomendasi->preferensi_label ?? 'Tidak ada preferensi khusus' }}</div>
                <div class="info-item"><strong>ID Rekomendasi:</strong> #{{ $rekomendasi->id }}</div>
            </div>
        </div>
        
        <!-- Informasi Penyakit -->
        <div class="disease-section">
            <div class="disease-header">
                @if($rekomendasi->penyakit->gambar_url)
                    <img src="{{ $rekomendasi->penyakit->gambar_url }}" alt="{{ $rekomendasi->penyakit->nama }}" class="disease-image">
                @else
                    <div class="disease-image-placeholder">🦠</div>
                @endif
                <div>
                    <div class="disease-title">Diagnosis: {{ $rekomendasi->penyakit->nama }}</div>
                    <div class="disease-desc">{{ Str::limit($rekomendasi->penyakit->deskripsi ?? 'Deskripsi penyakit tidak tersedia.', 200) }}</div>
                </div>
            </div>
        </div>
        
        <!-- Gejala yang Dipilih -->
        <div class="symptoms-section">
            <div class="section-title">📋 Gejala yang Terdeteksi ({{ count($gejalaTerpilih) }} gejala)</div>
            <div class="symptoms-list">
                @forelse($gejalaTerpilih as $gejala)
                    <span class="symptom-badge">
                        {{ data_get($gejala, 'kode', '') }} - {{ data_get($gejala, 'nama_gejala', 'Gejala tidak dikenal') }}
                    </span>
                @empty
                    <span style="color: #666; font-size: 12px;">Data gejala tidak tersedia</span>
                @endforelse
            </div>
        </div>
        
        <!-- Ranking Pupuk -->
        <div class="section">
            <h3>🏆 Ranking Rekomendasi Pupuk</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">Rank</th>
                        <th style="width: 200px;">Produk</th>
                        <th>Skor Kecocokan</th>
                        <th>Kandungan Utama</th>
                        <th>Fungsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekomendasi->detailPupuk as $item)
                    <tr>
                        <td><span class="rank-badge">#{{ $item->peringkat }}</span></td>
                        <td>
                            <div class="product-cell">
                                @if(optional($item->pupuk)->gambar_url)
                                    <img src="{{ $item->pupuk->gambar_url }}" alt="{{ $item->pupuk->nama }}" class="product-thumb">
                                @else
                                    <div class="product-thumb-placeholder">🧪</div>
                                @endif
                                <div class="product-info">
                                    <div class="product-name">{{ $item->pupuk->nama ?? '-' }}</div>
                                    <div class="product-code">Kode: {{ $item->pupuk->kode ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="score-badge">{{ number_format($item->nilai_vi, 6) }}</span></td>
                        <td>{{ Str::limit($item->pupuk->kandungan_detail ?? $item->pupuk->kandungan ?? '-', 40) }}</td>
                        <td>{{ Str::limit($item->pupuk->fungsi_utama ?? '-', 50) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- Ranking Pestisida -->
        <div class="section">
            <h3>🛡️ Ranking Rekomendasi Pestisida</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">Rank</th>
                        <th style="width: 200px;">Produk</th>
                        <th>Skor Kecocokan</th>
                        <th>Jenis</th>
                        <th>Bahan Aktif</th>
                        <th>Fungsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekomendasi->detailPestisida as $item)
                    <tr>
                        <td><span class="rank-badge">#{{ $item->peringkat }}</span></td>
                        <td>
                            <div class="product-cell">
                                @if(optional($item->pestisida)->gambar_url)
                                    <img src="{{ $item->pestisida->gambar_url }}" alt="{{ $item->pestisida->nama }}" class="product-thumb">
                                @else
                                    <div class="product-thumb-placeholder">💊</div>
                                @endif
                                <div class="product-info">
                                    <div class="product-name">{{ $item->pestisida->nama ?? '-' }}</div>
                                    <div class="product-code">Kode: {{ $item->pestisida->kode ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="score-badge">{{ number_format($item->nilai_vi, 6) }}</span></td>
                        <td>
                            @php
                                $jenisBadge = match($item->pestisida->jenis ?? '') {
                                    'fungisida' => '🍄 Fungisida',
                                    'bakterisida' => '🦠 Bakterisida',
                                    'insektisida' => '🐛 Insektisida',
                                    'herbisida' => '🌿 Herbisida',
                                    default => $item->pestisida->jenis ?? '-'
                                };
                            @endphp
                            {{ $jenisBadge }}
                        </td>
                        <td>{{ Str::limit($item->pestisida->bahan_aktif ?? $item->pestisida->kandungan_detail ?? '-', 40) }}</td>
                        <td>{{ Str::limit($item->pestisida->fungsi ?? '-', 50) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- Detail Teknis Produk Terbaik -->
        @php
            $topPupuk = $rekomendasi->detailPupuk->first();
            $topPestisida = $rekomendasi->detailPestisida->first();
        @endphp
        
        @if($topPupuk || $topPestisida)
        <div class="section">
            <h3>📖 Panduan Aplikasi Produk Terbaik</h3>
            
            @if($topPupuk)
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 15px; margin-bottom: 15px;">
                <div style="font-weight: bold; color: #166534; margin-bottom: 10px; font-size: 14px;">
                    🏅 Pupuk Pilihan Utama: {{ $topPupuk->pupuk->nama ?? '-' }}
                </div>
                <table style="margin: 0;">
                    <tr>
                        <td style="width: 150px;"><strong>Takaran / Dosis</strong></td>
                        <td>{{ $topPupuk->pupuk->takaran ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Cara Aplikasi</strong></td>
                        <td>{{ $topPupuk->pupuk->cara_aplikasi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Jadwal / Umur</strong></td>
                        <td>{{ $topPupuk->pupuk->jadwal_umur_aplikasi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Frekuensi</strong></td>
                        <td>{{ $topPupuk->pupuk->frekuensi_aplikasi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Efek Penggunaan</strong></td>
                        <td>{{ $topPupuk->pupuk->efek_penggunaan ?? '-' }}</td>
                    </tr>
                </table>
            </div>
            @endif
            
            @if($topPestisida)
            <div style="background: #fef3c7; border: 1px solid #fde68a; border-radius: 10px; padding: 15px;">
                <div style="font-weight: bold; color: #92400e; margin-bottom: 10px; font-size: 14px;">
                    🛡️ Pestisida Pilihan Utama: {{ $topPestisida->pestisida->nama ?? '-' }}
                </div>
                <table style="margin: 0;">
                    <tr>
                        <td style="width: 150px;"><strong>Takaran / Dosis</strong></td>
                        <td>{{ $topPestisida->pestisida->takaran ?? $topPestisida->pestisida->dosis ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Cara Aplikasi</strong></td>
                        <td>{{ $topPestisida->pestisida->cara_aplikasi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Jadwal / Umur</strong></td>
                        <td>{{ $topPestisida->pestisida->jadwal_umur_aplikasi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Frekuensi</strong></td>
                        <td>{{ $topPestisida->pestisida->frekuensi_aplikasi ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Efek Penggunaan</strong></td>
                        <td>{{ $topPestisida->pestisida->efek_penggunaan ?? '-' }}</td>
                    </tr>
                </table>
            </div>
            @endif
        </div>
        @endif
        
        <!-- Footer -->
        <div class="footer">
            <p>Dokumen ini dihasilkan secara otomatis oleh Sistem Pakar Diagnosa Penyakit Padi.</p>
            <p>Untuk konsultasi lebih lanjut, hubungi dinas pertanian terdekat atau tenaga ahli.</p>
            <p style="margin-top: 10px;">Dicetak pada: {{ now()->format('d F Y, H:i') }} WIB</p>
        </div>
    </div>
    
    <script>
        // Auto print on load
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
