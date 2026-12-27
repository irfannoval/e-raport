<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'xbriyaz', sans-serif;
            direction: rtl;
            text-align: center;
            color: #111827;
        }
        .frame {
            border: 4px double #065f46;
            padding: 36px 40px;
            min-height: 520px;
        }
        h1 {
            font-size: 28pt;
            color: #064e3b;
            margin: 8px 0;
        }
        h2 {
            font-size: 16pt;
            margin: 6px 0;
            color: #065f46;
        }
        p {
            font-size: 13pt;
            line-height: 1.9;
        }
        .name {
            font-size: 22pt;
            font-weight: bold;
            color: #064e3b;
            border-bottom: 1px solid #9ca3af;
            display: inline-block;
            padding: 2px 30px;
            margin: 8px 0;
        }
        .nomor {
            font-size: 11pt;
            color: #374151;
        }
    </style>
</head>
<body>
    <div class="frame">
        @if($logo_path)
            <img src="{{ $logo_path }}" style="height: 60px; margin-bottom: 8px;" alt="Logo">
        @endif
        <h2>{{ $profil->nama ?? 'Pondok Pesantren' }}</h2>
        <h1>شهادة التخرج</h1>
        <p class="nomor">رقم الشهادة: {{ $syahadah->nomor }}</p>
        <p>تشهد إدارة المعهد بأن الطالب / الطالبة:</p>
        <div class="name">{{ $santri->nama }}</div>
        <p>رقم القيد: {{ $santri->no_induk }}</p>
        <p>قد أتم / أتمت الدراسة بنجاح وتفوق في تاريخ {{ $syahadah->tanggal_lulus->format('d-m-Y') }}.</p>
        <p style="margin-top: 32px;">مدير المعهد</p>
        <p style="margin-top: 40px;"><strong>{{ $profil->pimpinan ?? '( ........................ )' }}</strong></p>
    </div>
</body>
</html>
