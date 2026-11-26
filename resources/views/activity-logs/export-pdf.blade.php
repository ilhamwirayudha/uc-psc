<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Audit Log Aktivitas — UC PSC</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ucpsc.png') }}">
    <style>
        @page {
            size: A4 landscape;
            margin: 1.4cm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.4;
            color: #000000;
            background: #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sheet {
            max-width: 29.7cm;
            margin: 0 auto;
            padding: 20px 24px;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .btn-print {
            background: #4A2380;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-back {
            background: #ffffff;
            color: #4A2380;
            border: 1px solid #d9c2f0;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            font-size: 15pt;
            font-weight: 700;
            color: #000000;
        }
        .header p {
            font-size: 9pt;
            color: #475569;
            margin-top: 2px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 14px;
        }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 6px 10px;
        }
        .meta-label {
            font-size: 7.5pt;
            color: #64748b;
            display: block;
        }
        .meta-val {
            font-size: 9pt;
            color: #000000;
            font-weight: 500;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        thead tr.bg-purple-deep\/95 {
            background-color: #4A2380;
            color: #ffffff;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            font-weight: 600;
            white-space: nowrap;
        }
        td {
            color: #000000;
            font-weight: 400;
        }
        .nowrap {
            white-space: nowrap;
        }
        .footer-sign {
            margin-top: 24px;
            display: flex;
            justify-content: space-between;
            font-size: 8.5pt;
            color: #334155;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .sheet {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="toolbar no-print">
            <a href="{{ route('activity-logs.index') }}" class="btn-back">← Kembali ke Log Aktivitas</a>
            <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan sebagai PDF</button>
        </div>

        <div class="header">
            <div>
                <h1>LAPORAN AUDIT LOG AKTIVITAS SISTEM</h1>
                <p>Universitas Ciputra Psychology Services Center (UC PSC)</p>
            </div>
            <div style="text-align: right;">
                <p>Dicetak pada: {{ $generatedAt }}</p>
                <p>Dicetak oleh: {{ $generatedBy }}</p>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-box">
                <span class="meta-label">Rentang Tanggal</span>
                <span class="meta-val">
                    {{ ($filters['date_from'] ?: 'Awal') . ' s/d ' . ($filters['date_to'] ?: 'Sekarang') }}
                </span>
            </div>
            <div class="meta-box">
                <span class="meta-label">Filter Kategori</span>
                <span class="meta-val">{{ $filters['category'] !== '' ? ($categoryLabels[$filters['category']] ?? $filters['category']) : 'Semua Kategori' }}</span>
            </div>
            <div class="meta-box">
                <span class="meta-label">Filter User / Peran</span>
                <span class="meta-val">
                    {{ $actorFilterLabel }}
                    @if($filters['role'] !== '')
                        ({{ $roleLabels[$filters['role']] ?? $filters['role'] }})
                    @endif
                </span>
            </div>
            <div class="meta-box">
                <span class="meta-label">Total Catatan Audit</span>
                <span class="meta-val">{{ count($logs) }} Entri</span>
            </div>
        </div>

        <table>
            <thead>
                <tr class="bg-purple-deep/95 text-white">
                    <th>No.</th>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>Peran</th>
                    <th>Kategori</th>
                    <th>Aktivitas</th>
                    <th>Keterangan &amp; Perubahan</th>
                    <th>Alasan Audit</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $idx => $row)
                    <tr>
                        <td class="nowrap">{{ $idx + 1 }}</td>
                        <td class="nowrap">{{ $row['time_table'] }}</td>
                        <td class="nowrap">{{ $row['actor_name'] }}</td>
                        <td class="nowrap">{{ $row['actor_role'] }}</td>
                        <td class="nowrap">{{ $row['category_label'] }}</td>
                        <td>{{ $row['title'] }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td>{{ $row['reason'] ?: '-' }}</td>
                        <td class="nowrap">{{ $row['ip_address'] ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 20px; color: #64748b;">
                            Tidak ada catatan log aktivitas sesuai filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-sign">
            <div>Dokumen ini dihasilkan otomatis dari Audit Trail UC PSC (bersifat append-only).</div>
            <div>Mengetahui, Pimpinan UC PSC</div>
        </div>
    </div>
</body>
</html>
