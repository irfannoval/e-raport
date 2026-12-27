<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajar_mapel', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ustadz_id')->constrained('ustadz')->cascadeOnDelete();
            $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $t->foreignId('komponen_id')->constrained('komponen')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['ustadz_id', 'kelas_id', 'komponen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajar_mapel');
    }
};
