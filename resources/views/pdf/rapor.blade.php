<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'xbriyaz', sans-serif;
            font-size: 9pt;
            color: #111827;
            direction: rtl;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #065f46;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header h1 {
            margin: 0;
            font-size: 14pt;
            color: #064e3b;
        }
        .header p {
            margin: 2px 0 0;
            font-size: 8.5pt;
            color: #374151;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            font-size: 8.5pt;
        }
        .meta td {
            padding: 2px 6px;
        }
        table.nilai {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        table.nilai th, table.nilai td {
            border: 1px solid #374151;
            padding: 2.5px 4px;
            text-align: center;
        }
        table.nilai th {
            background-color: #ecfdf5;
            color: #064e3b;
            font-weight: bold;
        }
        table.nilai td.mapel {
            text-align: right;
            font-weight: bold;
        }
        .low {
            color: #b91c1c;
            font-weight: bold;
        }
        .summary-row td {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .keputusan {
            margin-top: 6px;
            padding: 4px 8px;
            border: 1px solid #065f46;
            background-color: #f0fdf4;
            font-size: 8.5pt;
        }
        table.ttd {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        table.ttd td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 4px;
        }
        .ttd-space {
            height: 36px;
        }
        .draf-badge {
            color: #b45309;
            font-size: 8pt;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        @if($logo_path)
            <img src="{{ $logo_path }}" style="height: 38px; float: right;" alt="Logo">
        @endif
        <h1>كشف الدرجات / {{ $profil->nama ?? 'Pondok Pesantren' }}</h1>
        <p>{{ $profil->alamat ?? '' }}</p>
        @if($has_draf)
            <p class="draf-badge">مسودة - لم يعتمد بعد (DRAF)</p>
        @endif
    </div>

    <table class="meta">
        <tr>
            <td style="width: 35%;"><strong>اسم الطالب / الطالبة:</strong> {{ $santri->nama }}</td>
            <td style="width: 22%;"><strong>رقم القيد:</strong> {{ $santri->no_induk }}</td>
            <td style="width: 22%;"><strong>الصف:</strong> {{ $kelas->nama }}</td>
            <td style="width: 21%;"><strong>السنة الدراسية:</strong> {{ $tahun_ajaran->nama }}</td>
        </tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th rowspan="2" style="width: 4%;">م</th>
                <th rowspan="2" style="width: 28%;">المواد الدراسية</th>
                <th colspan="3">{{ $periode1?->nama ?? 'الفصل الدراسي الأول' }}</th>
                <th colspan="3">{{ $periode2?->nama ?? 'الفصل الدراسي الثاني' }}</th>
            </tr>
            <tr>
                <th style="width: 11%;">اليومية</th>
                <th style="width: 11%;">الامتحان</th>
                <th style="width: 12%;">المتوسط</th>
                <th style="width: 11%;">اليومية</th>
                <th style="width: 11%;">الامتحان</th>
                <th style="width: 12%;">المتوسط</th>
            </tr>
        </thead>
        <tbody>
            @foreach($komponen_list as $i => $komponen)
                @php
                    $isAngka = $komponen->kelompokNilai?->jenis_isian === \App\Enums\JenisIsian::Angka;
                    $kkm = $komponen->kkm !== null ? (float) $komponen->kkm : null;
                    $n1 = $nilai1->get($komponen->id);
                    $n2 = $nilai2->get($komponen->id);
                    $h1 = $n1?->nilai_harian !== null ? (float) $n1->nilai_harian : null;
                    $u1 = $n1?->nilai_ujian !== null ? (float) $n1->nilai_ujian : null;
                    $r1 = $n1?->rataRata();
                    $h2 = $n2?->nilai_harian !== null ? (float) $n2->nilai_harian : null;
                    $u2 = $n2?->nilai_ujian !== null ? (float) $n2->nilai_ujian : null;
                    $r2 = $n2?->rataRata();
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="mapel">{{ $komponen->nama_arab ?: $komponen->nama }} <span style="font-weight:normal; font-size:7pt; color:#4b5563;">({{ $komponen->nama }})</span></td>
                    @if($isAngka)
                        <td class="{{ $kkm !== null && $h1 !== null && $h1 < $kkm ? 'low' : '' }}">{{ $h1 !== null ? number_format($h1, 1) : '-' }}</td>
                        <td class="{{ $kkm !== null && $u1 !== null && $u1 < $kkm ? 'low' : '' }}">{{ $u1 !== null ? number_format($u1, 1) : '-' }}</td>
                        <td>{{ $r1 !== null ? number_format($r1, 1) : '-' }}</td>
                        <td class="{{ $kkm !== null && $h2 !== null && $h2 < $kkm ? 'low' : '' }}">{{ $h2 !== null ? number_format($h2, 1) : '-' }}</td>
                        <td class="{{ $kkm !== null && $u2 !== null && $u2 < $kkm ? 'low' : '' }}">{{ $u2 !== null ? number_format($u2, 1) : '-' }}</td>
                        <td>{{ $r2 !== null ? number_format($r2, 1) : '-' }}</td>
                    @else
                        <td colspan="3">{{ $n1?->huruf ?? '-' }}</td>
                        <td colspan="3">{{ $n2?->huruf ?? '-' }}</td>
                    @endif
                </tr>
            @endforeach
            <tr class="summary-row">
                <td colspan="2" style="text-align:right;">المجموع (Jumlah)</td>
                <td>{{ $ringkasan1 ? number_format($ringkasan1['jumlah_harian'], 1) : '-' }}</td>
                <td>{{ $ringkasan1 ? number_format($ringkasan1['jumlah_ujian'], 1) : '-' }}</td>
                <td>{{ $ringkasan1 ? number_format($ringkasan1['jumlah_rata'], 1) : '-' }}</td>
                <td>{{ $ringkasan2 ? number_format($ringkasan2['jumlah_harian'], 1) : '-' }}</td>
                <td>{{ $ringkasan2 ? number_format($ringkasan2['jumlah_ujian'], 1) : '-' }}</td>
                <td>{{ $ringkasan2 ? number_format($ringkasan2['jumlah_rata'], 1) : '-' }}</td>
            </tr>
            <tr class="summary-row">
                <td colspan="2" style="text-align:right;">المعدل (Rata-rata)</td>
                <td>{{ $ringkasan1 && $ringkasan1['rata_harian'] !== null ? number_format($ringkasan1['rata_harian'], 2) : '-' }}</td>
                <td>{{ $ringkasan1 && $ringkasan1['rata_ujian'] !== null ? number_format($ringkasan1['rata_ujian'], 2) : '-' }}</td>
                <td>{{ $ringkasan1 && $ringkasan1['rata_akhir'] !== null ? number_format($ringkasan1['rata_akhir'], 2) : '-' }} {{ $ringkasan1['predikat']['predikat'] ?? '' }}</td>
                <td>{{ $ringkasan2 && $ringkasan2['rata_harian'] !== null ? number_format($ringkasan2['rata_harian'], 2) : '-' }}</td>
                <td>{{ $ringkasan2 && $ringkasan2['rata_ujian'] !== null ? number_format($ringkasan2['rata_ujian'], 2) : '-' }}</td>
                <td>{{ $ringkasan2 && $ringkasan2['rata_akhir'] !== null ? number_format($ringkasan2['rata_akhir'], 2) : '-' }} {{ $ringkasan2['predikat']['predikat'] ?? '' }}</td>
            </tr>
            <tr class="summary-row">
                <td colspan="2" style="text-align:right;">الترتيب (Peringkat)</td>
                <td colspan="3">{{ $rank1 && $rank1['peringkat'] ? $rank1['peringkat'] . ' / ' . $rank1['total_santri'] : '-' }}</td>
                <td colspan="3">{{ $rank2 && $rank2['peringkat'] ? $rank2['peringkat'] . ' / ' . $rank2['total_santri'] : '-' }}</td>
            </tr>
            <tr>
                <td colspan="2" style="text-align:right; font-weight:bold;">الغياب: مرض / إذن / بدون إذن</td>
                <td>مرض: {{ $rapor1?->sakit ?? 0 }}</td>
                <td>إذن: {{ $rapor1?->izin ?? 0 }}</td>
                <td>غياب: {{ $rapor1?->alpa ?? 0 }}</td>
                <td>مرض: {{ $rapor2?->sakit ?? 0 }}</td>
                <td>إذن: {{ $rapor2?->izin ?? 0 }}</td>
                <td>غياب: {{ $rapor2?->alpa ?? 0 }}</td>
            </tr>
            @if($rapor1?->capaianTahfidz || $rapor2?->capaianTahfidz)
                <tr>
                    <td colspan="2" style="text-align:right; font-weight:bold;">تحفيظ القرآن (Tahfidz)</td>
                    <td colspan="3">
                        @if($t1 = $rapor1?->capaianTahfidz)
                            {{ $t1->surat_awal }}:{{ $t1->ayat_awal }} - {{ $t1->surat_akhir }}:{{ $t1->ayat_akhir }} ({{ $t1->jumlah_hafalan }} جزء)
                        @else - @endif
                    </td>
                    <td colspan="3">
                        @if($t2 = $rapor2?->capaianTahfidz)
                            {{ $t2->surat_awal }}:{{ $t2->ayat_awal }} - {{ $t2->surat_akhir }}:{{ $t2->ayat_akhir }} ({{ $t2->jumlah_hafalan }} جزء)
                        @else - @endif
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="keputusan">
        <strong>القرار (Keputusan Kenaikan):</strong>
        {{ $anggota->keputusan ? $anggota->keputusan->arabicLabel() . ' (' . $anggota->keputusan->label() . ')' : '..............................' }}
        @if($rapor2?->catatan || $rapor1?->catatan)
            &nbsp;|&nbsp; <strong>ملاحظة:</strong> {{ $rapor2?->catatan ?: $rapor1?->catatan }}
        @endif
    </div>

    <table class="ttd">
        <tr>
            <td>
                الأستاذ / ولي الفصل<br>
                <div class="ttd-space"></div>
                <strong>{{ $kelas->waliKelas?->nama ?? '( ........................ )' }}</strong>
            </td>
            <td>
                ولي الأمر<br>
                <div class="ttd-space"></div>
                <strong>{{ $santri->waliSantri?->nama ?? '( ........................ )' }}</strong>
            </td>
            <td>
                مدير المعهد<br>
                <div class="ttd-space"></div>
                <strong>{{ $profil->pimpinan ?? '( ........................ )' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
