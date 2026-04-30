<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan kolom certainty_factor pada tabel pivot penyakit_gejala
     * untuk menyimpan bobot keyakinan pakar terhadap hubungan gejala-penyakit.
     * 
     * Nilai CF Rule:
     * - 0.0 - 1.0 : Tingkat keyakinan positif (mendukung diagnosis)
     * - -1.0 - 0.0 : Tingkat keyakinan negatif (menentang diagnosis)
     * - 0.0 : Netral/tidak ada hubungan
     */
    public function up(): void
    {
        Schema::table('penyakit_gejala', function (Blueprint $table) {
            $table->decimal('certainty_factor', 5, 4)->default(0.8)->after('id_gejala')
                  ->comment('CF Rule: Bobot keyakinan pakar (-1.0 sampai 1.0)');
            
            // Tambah index untuk performa query
            $table->index(['id_penyakit', 'certainty_factor']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penyakit_gejala', function (Blueprint $table) {
            $table->dropIndex(['id_penyakit', 'certainty_factor']);
            $table->dropColumn('certainty_factor');
        });
    }
};
