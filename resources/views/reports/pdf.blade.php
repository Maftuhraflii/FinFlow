<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan — {{ $report['period_label'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 20px; }
        .header { background: #0f294a; color: #ffffff; padding: 14px 18px; border-radius: 6px; margin-bottom: 16px; }
        .header h1 { margin: 0 0 4px 0; font-size: 16px; }
        .header p { margin: 0; font-size: 10px; color: #cbd5e1; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary-box { border: 1px solid #cbd5e1; padding: 10px; width: 25%; }
        .summary-label { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .summary-value { font-size: 13px; font-weight: bold; margin-top: 4px; }
        .text-green { color: #059669; }
        .text-red { color: #dc2626; }
        .text-blue { color: #1d4ed8; }
        h2 { font-size: 13px; color: #0f294a; margin: 14px 0 8px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #f1f5f9; text-align: left; padding: 7px 8px; border-bottom: 1px solid #cbd5e1; font-size: 10px; }
        table.data td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>FinFlow — Laporan Keuangan Pribadi</h1>
        <p>{{ $user->name }} ({{ $user->email }}) &middot; {{ $report['period_label'] }}</p>
    </div>

    @php $s = $report['summary']; @endphp
    <table class="grid">
        <tr>
            <td class="summary-box">
                <div class="summary-label">Total Pemasukan</div>
                <div class="summary-value text-green">{{ \App\Support\MoneyFormatter::rupiah($s['total_income']) }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-label">Total Pengeluaran</div>
                <div class="summary-value text-red">{{ \App\Support\MoneyFormatter::rupiah($s['total_expense']) }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-label">Saldo Bersih</div>
                <div class="summary-value text-blue">{{ \App\Support\MoneyFormatter::rupiah($s['net_balance']) }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-label">Rasio Tabungan</div>
                <div class="summary-value">{{ $s['savings_rate'] }}%</div>
            </td>
        </tr>
    </table>

    <h2>Pengeluaran Berdasarkan Kategori</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Kategori</th>
                <th class="text-right">Jumlah Transaksi</th>
                <th class="text-right">Total</th>
                <th class="text-right">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['expense_by_category'] as $cat)
                <tr>
                    <td>{{ $cat['name'] }}</td>
                    <td class="text-right">{{ $cat['count'] }}</td>
                    <td class="text-right">{{ \App\Support\MoneyFormatter::rupiah($cat['total']) }}</td>
                    <td class="text-right">{{ $cat['percentage'] }}%</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada data pengeluaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Riwayat Transaksi</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Judul</th>
                <th>Jenis</th>
                <th>Kategori</th>
                <th>Rekening</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['transactions'] as $tx)
                <tr>
                    <td>{{ $tx->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $tx->title }}</td>
                    <td>{{ $tx->type_label }}</td>
                    <td>{{ $tx->type === 'transfer' ? 'Transfer' : ($tx->category?->name ?? '-') }}</td>
                    <td>
                        {{ $tx->account?->name }}
                        @if ($tx->type === 'transfer' && $tx->destinationAccount)
                            -> {{ $tx->destinationAccount->name }}
                        @endif
                    </td>
                    <td class="text-right">{{ \App\Support\MoneyFormatter::rupiah($tx->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
