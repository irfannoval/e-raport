<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'xbriyaz', sans-serif;
            font-size: 9.5pt;
            color: #111827;
            direction: rtl;
        }
        table.rapor {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.rapor th,
        table.rapor td {
            border: 1px solid #111827;
            padding: 3px 5px;
            text-align: center;
            vertical-align: middle;
        }
        .header-row td {
            font-size: 10.5pt;
            font-weight: bold;
            padding: 8px 10px;
            text-align: right;
        }
        .col-no {
            width: 6%;
        }
        .col-mapel {
            width: 34%;
            text-align: right;
        }
        .col-score {
            width: 10%;
        }
        .col-side {
            width: 20%;
        }
        .mapel-title {
            font-size: 15pt;
            font-weight: bold;
        }
        .sub-header {
            font-size: 9pt;
            font-weight: bold;
        }
        .year-header {
            font-size: 9.5pt;
            font-weight: bold;
            vertical-align: middle;
        }
        .mapel-name {
            text-align: right !important;
            font-size: 10pt;
            padding-right: 6px;
        }
        .score-cell {
            font-size: 10pt;
        }
        .low {
            color: #b91c1c;
            font-weight: bold;
        }
        .summary-label {
            text-align: right !important;
            font-weight: bold;
            font-size: 9.5pt;
            padding-right: 8px;
        }
        .side-block {
            vertical-align: top !important;
            text-align: center;
            font-size: 9pt;
            padding: 6px 4px;
        }
        .side-label {
            font-weight: bold;
            margin-bottom: 4px;
        }
        .side-sign {
            margin-top: 26px;
            font-size: 8.5pt;
        }
        .absen-vertical {
            font-size: 8pt;
            font-weight: bold;
            text-align: center;
        }
        .footer-keputusan {
            text-align: right !important;
            vertical-align: middle !important;
            padding: 10px 12px;
            font-size: 10pt;
            line-height: 2;
        }
        .draf-note {
            color: #b45309;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    @if($has_draf)
        <div class="draf-note">مسودة</div>
    @endif

    @php
        $komponenRows = $komponen_list->values();
        $totalKomponen = $komponenRows->count();
        $displayRows = max(4, $totalKomponen);
        $rowSpanSide1 = max(1, (int) ceil($displayRows / 4));
        $rowSpanSide2 = max(1, (int) ceil(($displayRows - $rowSpanSide1) / 3));
        $rowSpanSide3 = max(1, (int) ceil(($displayRows - $rowSpanSide1 - $rowSpanSide2) / 2));
        $rowSpanSide4 = max(1, $displayRows - $rowSpanSide1 - $rowSpanSide2 - $rowSpanSide3);

        $idxStart2 = $rowSpanSide1;
        $idxStart3 = $rowSpanSide1 + $rowSpanSide2;
        $idxStart4 = $rowSpanSide1 + $rowSpanSide2 + $rowSpanSide3;

        $totalNilai1 = $ringkasan1 ? ($ringkasan1['jumlah_harian'] + $ringkasan1['jumlah_ujian']) : null;
        $totalNilai2 = $ringkasan2 ? ($ringkasan2['jumlah_harian'] + $ringkasan2['jumlah_ujian']) : null;
        $keputusan = $anggota->keputusan?->value ?? null;
        $waliKelasNama = $kelas->waliKelas?->nama ?? '';
        $waliSantriNama = $santri->waliSantri?->nama ?? '';
        $mudirNama = $profil->pimpinan ?? '';
    @endphp

    <table class="rapor">
        <tr class="header-row">
            <td colspan="7">
                <table style="width:100%; border:none; border-collapse:collapse;">
                    <tr>
                        <td style="border:none; width:60%; text-align:right; padding:0;">
                            اسم الطالب : {{ $santri->nama }}
                        </td>
                        <td style="border:none; width:40%; text-align:right; padding:0;">
                            القسم : {{ $kelas->nama }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <th rowspan="3" colspan="2" class="mapel-title" style="width:40%;">المواد</th>
            <th colspan="4" class="sub-header" style="width:40%;">الدرجة التي نالها الطالب</th>
            <th rowspan="3" class="year-header col-side">سنة : {{ $tahun_ajaran->nama }}</th>
        </tr>
        <tr>
            <th colspan="2" class="sub-header">النصف الأول</th>
            <th colspan="2" class="sub-header">النصف الثاني</th>
        </tr>
        <tr>
            <th class="sub-header col-score">يومية</th>
            <th class="sub-header col-score">امتحانية</th>
            <th class="sub-header col-score">يومية</th>
            <th class="sub-header col-score">امتحانية</th>
        </tr>

        @for($i = 0; $i < $displayRows; $i++)
            @php
                $komponen = $komponenRows->get($i);
                $isAngka = $komponen && $komponen->kelompokNilai?->jenis_isian === \App\Enums\JenisIsian::Angka;
                $kkm = $komponen && $komponen->kkm !== null ? (float) $komponen->kkm : null;
                $n1 = $komponen ? $nilai1->get($komponen->id) : null;
                $n2 = $komponen ? $nilai2->get($komponen->id) : null;
                $h1 = $n1?->nilai_harian !== null ? (float) $n1->nilai_harian : null;
                $u1 = $n1?->nilai_ujian !== null ? (float) $n1->nilai_ujian : null;
                $h2 = $n2?->nilai_harian !== null ? (float) $n2->nilai_harian : null;
                $u2 = $n2?->nilai_ujian !== null ? (float) $n2->nilai_ujian : null;
            @endphp
            <tr>
                <td class="col-no">{{ $komponen ? $i + 1 : '' }}</td>
                <td class="col-mapel mapel-name">{{ $komponen ? ($komponen->nama_arab ?: $komponen->nama) : '' }}</td>
                @if(! $komponen)
                    <td class="col-score score-cell"></td>
                    <td class="col-score score-cell"></td>
                    <td class="col-score score-cell"></td>
                    <td class="col-score score-cell"></td>
                @elseif($isAngka)
                    <td class="col-score score-cell {{ $kkm !== null && $h1 !== null && $h1 < $kkm ? 'low' : '' }}">{{ $h1 !== null ? rtrim(rtrim(number_format($h1, 1), '0'), '.') : '' }}</td>
                    <td class="col-score score-cell {{ $kkm !== null && $u1 !== null && $u1 < $kkm ? 'low' : '' }}">{{ $u1 !== null ? rtrim(rtrim(number_format($u1, 1), '0'), '.') : '' }}</td>
                    <td class="col-score score-cell {{ $kkm !== null && $h2 !== null && $h2 < $kkm ? 'low' : '' }}">{{ $h2 !== null ? rtrim(rtrim(number_format($h2, 1), '0'), '.') : '' }}</td>
                    <td class="col-score score-cell {{ $kkm !== null && $u2 !== null && $u2 < $kkm ? 'low' : '' }}">{{ $u2 !== null ? rtrim(rtrim(number_format($u2, 1), '0'), '.') : '' }}</td>
                @else
                    <td colspan="2" class="score-cell">{{ $n1?->huruf ?? '' }}</td>
                    <td colspan="2" class="score-cell">{{ $n2?->huruf ?? '' }}</td>
                @endif

                @if($i === 0)
                    <td rowspan="{{ $rowSpanSide1 }}" class="side-block">
                        <div class="side-label">النصف الأول</div>
                        <div class="side-label">الأستاذ</div>
                        <div class="side-sign">( {{ $waliKelasNama !== '' ? $waliKelasNama : '_________' }} )</div>
                    </td>
                @elseif($i === $idxStart2)
                    <td rowspan="{{ $rowSpanSide2 }}" class="side-block">
                        <div class="side-label">الولى</div>
                        <div class="side-sign">( {{ $waliSantriNama !== '' ? $waliSantriNama : '_________' }} )</div>
                    </td>
                @elseif($i === $idxStart3)
                    <td rowspan="{{ $rowSpanSide3 }}" class="side-block">
                        <div class="side-label">النصف الثاني</div>
                        <div class="side-label">الأستاذ</div>
                        <div class="side-sign">( {{ $waliKelasNama !== '' ? $waliKelasNama : '_________' }} )</div>
                    </td>
                @elseif($i === $idxStart4)
                    <td rowspan="{{ $rowSpanSide4 }}" class="side-block">
                        <div class="side-label">الولى</div>
                        <div class="side-sign">( {{ $waliSantriNama !== '' ? $waliSantriNama : '_________' }} )</div>
                    </td>
                @endif
            </tr>
        @endfor

        <tr>
            <td colspan="2" class="summary-label">مجموع الدرجات</td>
            <td colspan="2" class="score-cell"><strong>{{ $rapor1 && $totalNilai1 !== null && $ringkasan1['jumlah_mapel_terisi'] > 0 ? rtrim(rtrim(number_format($totalNilai1, 1), '0'), '.') : '' }}</strong></td>
            <td colspan="2" class="score-cell"><strong>{{ $rapor2 && $totalNilai2 !== null && $ringkasan2['jumlah_mapel_terisi'] > 0 ? rtrim(rtrim(number_format($totalNilai2, 1), '0'), '.') : '' }}</strong></td>
            <td rowspan="3" class="side-block" style="vertical-align: top;">
                <div class="side-label">العظة</div>
                @php
                    $catatanRapor = $rapor2?->catatan ?: $rapor1?->catatan;
                @endphp
                @if($catatanRapor)
                    <div style="font-size: 7.5pt; line-height: 1.35; margin-top: 4px; font-weight: normal; text-align: right; padding: 0 3px;">
                        {{ $catatanRapor }}
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="2" class="summary-label">نتيجة المعدلة</td>
            <td colspan="2" class="score-cell"><strong>{{ $ringkasan1 && $ringkasan1['rata_akhir'] !== null ? number_format($ringkasan1['rata_akhir'], 1) : '' }}</strong></td>
            <td colspan="2" class="score-cell"><strong>{{ $ringkasan2 && $ringkasan2['rata_akhir'] !== null ? number_format($ringkasan2['rata_akhir'], 1) : '' }}</strong></td>
        </tr>
        <tr>
            <td colspan="2" class="summary-label">الفائز</td>
            <td colspan="2" class="score-cell"><strong>{{ $rank1 && $rank1['peringkat'] ? $rank1['peringkat'] : '' }}</strong></td>
            <td colspan="2" class="score-cell"><strong>{{ $rank2 && $rank2['peringkat'] ? $rank2['peringkat'] : '' }}</strong></td>
        </tr>

        <tr>
            <td rowspan="3" class="absen-vertical">عدم الحضور</td>
            <td class="summary-label">بمرض</td>
            <td colspan="2" class="score-cell">{{ $rapor1 ? $rapor1->sakit : '' }}</td>
            <td colspan="2" class="score-cell">{{ $rapor2 ? $rapor2->sakit : '' }}</td>
            <td rowspan="3" style="font-weight:bold; font-size:10pt;">ايام</td>
        </tr>
        <tr>
            <td class="summary-label">بعذر</td>
            <td colspan="2" class="score-cell">{{ $rapor1 ? $rapor1->izin : '' }}</td>
            <td colspan="2" class="score-cell">{{ $rapor2 ? $rapor2->izin : '' }}</td>
        </tr>
        <tr>
            <td class="summary-label">بغير عذر</td>
            <td colspan="2" class="score-cell">{{ $rapor1 ? $rapor1->alpa : '' }}</td>
            <td colspan="2" class="score-cell">{{ $rapor2 ? $rapor2->alpa : '' }}</td>
        </tr>

        <tr>
            <td colspan="6" class="footer-keputusan">
                <div>
                    ينتقل إلى : {{ $keputusan === 'naik' && $kelas_tujuan ? $kelas_tujuan->nama : '__________________' }}
                    &nbsp;&nbsp;&nbsp;&nbsp;
                    القسم : {{ $keputusan === 'naik' && $kelas_tujuan ? $kelas_tujuan->tingkat : '____________' }}
                </div>
                <div>
                    يثبت في : {{ $keputusan === 'tinggal' ? $kelas->nama : '__________________' }}
                </div>
            </td>
            <td class="side-block">
                <div class="side-label">المدير</div>
                <div class="side-sign">( {{ $mudirNama !== '' ? $mudirNama : '_________' }} )</div>
            </td>
        </tr>
    </table>
</body>
</html>
