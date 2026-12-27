<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel users bawaan Laravel disesuaikan: login pakai username
        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->change();
            $t->string('username', 50)->unique()->after('name');
            $t->enum('role', ['admin', 'ustadz', 'wali'])->after('password');
            $t->boolean('is_active')->default(true)->after('role');
        });

        Schema::create('profil_lembaga', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->text('alamat')->nullable();
            $t->string('logo')->nullable();
            $t->string('pimpinan')->nullable();
            $t->timestamps();
        });

        Schema::create('skala_predikat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profil_lembaga_id')->constrained('profil_lembaga')->cascadeOnDelete();
            $t->decimal('nilai_minimal', 3, 1);
            $t->string('predikat', 20);
            $t->string('arti', 50);
        });

        Schema::create('bank_kalimat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profil_lembaga_id')->constrained('profil_lembaga')->cascadeOnDelete();
            $t->enum('kategori', ['tinggi', 'sedang', 'rendah']);
            $t->text('kalimat');
        });

        Schema::create('ustadz', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('nama');
            $t->string('jabatan')->nullable();
            $t->string('no_hp', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('wali_santri', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('nama');
            $t->string('no_hp', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('santri', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wali_santri_id')->nullable()->constrained('wali_santri')->nullOnDelete();
            $t->string('no_induk', 30)->unique();
            $t->string('nama');
            $t->enum('jenis_kelamin', ['L', 'P']);
            $t->date('tanggal_lahir')->nullable();
            $t->enum('status', ['aktif', 'lulus', 'keluar'])->default('aktif');
            $t->timestamps();
        });

        Schema::create('tahun_ajaran', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 20)->unique();
            $t->timestamps();
        });

        Schema::create('periode', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $t->string('nama', 50);
            $t->date('tanggal_mulai')->nullable();
            $t->date('tanggal_selesai')->nullable();
            $t->date('tanggal_rapor')->nullable();
            $t->boolean('is_aktif')->default(false);
            $t->timestamps();
            $t->unique(['tahun_ajaran_id', 'nama']);
        });

        Schema::create('kelas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $t->foreignId('wali_kelas_id')->nullable()->constrained('ustadz')->nullOnDelete();
            $t->string('nama', 50);
            $t->string('tingkat', 30);
            $t->timestamps();
            $t->unique(['tahun_ajaran_id', 'nama']);
        });

        Schema::create('anggota_kelas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $t->foreignId('santri_id')->constrained('santri')->restrictOnDelete();
            $t->enum('keputusan', ['naik', 'tinggal', 'lulus', 'keluar'])->nullable();
            $t->timestamps();
            $t->unique(['kelas_id', 'santri_id']);
        });

        Schema::create('rapor', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anggota_kelas_id')->constrained('anggota_kelas')->restrictOnDelete();
            $t->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $t->enum('status', ['draf', 'final'])->default('draf');
            $t->unsignedSmallInteger('sakit')->default(0);
            $t->unsignedSmallInteger('izin')->default(0);
            $t->unsignedSmallInteger('alpa')->default(0);
            $t->text('catatan')->nullable();
            $t->timestamp('difinalisasi_pada')->nullable();
            $t->timestamps();
            $t->unique(['anggota_kelas_id', 'periode_id']);
        });

        Schema::create('log_buka_kunci', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rapor_id')->constrained('rapor')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->text('alasan');
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('kelompok_nilai', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->enum('jenis_isian', ['angka', 'lulus_belum', 'predikat']);
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
        });

        Schema::create('komponen', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelompok_nilai_id')->constrained('kelompok_nilai')->restrictOnDelete();
            $t->string('nama');
            $t->string('nama_arab')->nullable();
            $t->string('tingkat', 30)->nullable(); // kosong = semua tingkat
            $t->decimal('kkm', 3, 1)->nullable();
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->boolean('is_aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('nilai', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rapor_id')->constrained('rapor')->cascadeOnDelete();
            $t->foreignId('komponen_id')->constrained('komponen')->restrictOnDelete();
            $t->decimal('nilai_harian', 3, 1)->nullable(); // skala 1-10
            $t->decimal('nilai_ujian', 3, 1)->nullable();  // skala 1-10
            $t->string('huruf', 10)->nullable(); // lulus/belum atau SB, B, C, PB
            $t->timestamps();
            $t->unique(['rapor_id', 'komponen_id']);
        });

        Schema::create('capaian_tahfidz', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rapor_id')->unique()->constrained('rapor')->cascadeOnDelete();
            $t->decimal('juz_awal', 4, 1)->nullable();
            $t->string('surat_awal', 50)->nullable();
            $t->unsignedSmallInteger('ayat_awal')->nullable();
            $t->decimal('jumlah_hafalan', 4, 1)->nullable();
            $t->string('surat_akhir', 50)->nullable();
            $t->unsignedSmallInteger('ayat_akhir')->nullable();
            $t->timestamps();
        });

        Schema::create('ujian_tahfidz', function (Blueprint $t) {
            $t->id();
            $t->foreignId('santri_id')->constrained('santri')->restrictOnDelete();
            $t->foreignId('penguji_id')->constrained('ustadz')->restrictOnDelete();
            $t->date('tanggal');
            $t->string('jenis', 50);
            $t->string('nilai', 30)->nullable();
            $t->timestamps();
        });

        Schema::create('syahadah', function (Blueprint $t) {
            $t->id();
            $t->foreignId('santri_id')->unique()->constrained('santri')->restrictOnDelete();
            $t->string('nomor', 100)->unique();
            $t->date('tanggal_lulus');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'syahadah', 'ujian_tahfidz', 'capaian_tahfidz', 'nilai', 'komponen',
            'kelompok_nilai', 'log_buka_kunci', 'rapor', 'anggota_kelas', 'kelas',
            'periode', 'tahun_ajaran', 'santri', 'wali_santri', 'ustadz',
            'bank_kalimat', 'skala_predikat', 'profil_lembaga',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['username', 'role', 'is_active']);
        });
    }
};
