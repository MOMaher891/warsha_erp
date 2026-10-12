<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body {
            font-family: 'Cairo', 'DejaVu Sans', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #d97706;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .business-title {
            font-size: 18px;
            font-weight: bold;
            color: #b45309;
        }
        .report-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .meta-text {
            font-size: 10px;
            color: #64748b;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.data-table th {
            background-color: #fef3c7;
            color: #92400e;
            font-weight: bold;
            padding: 6px 8px;
            border: 1px solid #fde68a;
            font-size: 10px;
            text-align: right;
        }
        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10px;
            text-align: right;
        }
        table.data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .totals-box {
            margin-top: 12px;
            padding: 8px 12px;
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            border-radius: 6px;
        }
        .totals-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-box td {
            padding: 4px 8px;
            font-weight: bold;
            font-size: 11px;
            color: #92400e;
        }
        .footer {
            margin-top: 15px;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <div class="business-title">{{ setting('business_name', 'معرض وورشة الأثاث المتميزة') }}</div>
                    <div class="meta-text">{{ setting('address', 'جمهورية مصر العربية') }}</div>
                    <div class="meta-text">الهاتف: {{ setting('phone', '01000000000') }}</div>
                </td>
                <td style="width: 40%; text-align: left; vertical-align: top;">
                    <div class="report-title">{{ $report['title'] }}</div>
                    <div class="meta-text">الفترة: {{ $report['period'] }}</div>
                    <div class="meta-text">تاريخ الطباعة: {{ date('d/m/Y H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30px; text-align: center;">#</th>
                @foreach($report['columns'] as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $index => $row)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    @foreach($row as $val)
                        <td>{{ $val }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report['columns']) + 1 }}" style="text-align: center; padding: 15px; color: #94a3b8;">
                        لا توجد بيانات مسجلة في هذا التقرير للفترة المحددة.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($report['totals']))
        <div class="totals-box">
            <table>
                <tr>
                    <td style="width: 120px; color: #b45309;">ملخص الإجماليات:</td>
                    @foreach($report['totals'] as $label => $val)
                        <td>{{ $label }}: <span style="color: #047857;">{{ $val }}</span></td>
                    @endforeach
                </tr>
            </table>
        </div>
    @endif

    <div class="footer">
        تم استخراج هذا التقرير آلياً من نظام إدارة المعرض والورشة (Warsha-ERP) — صادر بتاريخ {{ date('d/m/Y H:i') }}
    </div>
</body>
</html>
