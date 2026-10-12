<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إيصال حراري {{ $order->order_number }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        body {
            font-family: 'Cairo', monospace, sans-serif;
            direction: rtl;
            text-align: right;
            width: 76mm;
            margin: 2mm auto;
            padding: 2mm;
            font-size: 11px;
            color: #000;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .business-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }
        .double-divider {
            border-top: 2px solid #000;
            margin: 6px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th, table td {
            padding: 3px 0;
            font-size: 11px;
        }
        .bold { font-weight: bold; }
        .big-total {
            font-size: 14px;
            font-weight: bold;
        }
        .footer {
            font-size: 9px;
            margin-top: 8px;
        }
        .no-print {
            text-align: center;
            margin-bottom: 10px;
        }
        .print-btn {
            background: #000;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="print-btn" onclick="window.print()">طباعة بون حراري (80mm)</button>
    </div>

    <div class="text-center">
        <div class="business-name">{{ setting('business_name', 'معرض وورشة الأثاث') }}</div>
        <div>{{ setting('phone', '01000000000') }}</div>
        <div>{{ setting('address', 'العنوان') }}</div>
        <div class="divider"></div>
        <div class="bold">إيصال أمر شغل / مبيعات</div>
        <div>رقم: {{ $order->order_number }}</div>
        <div>التاريخ: {{ format_date($order->order_date) }}</div>
    </div>

    <div class="divider"></div>

    <div><strong>العميل:</strong> {{ $order->customer?->name ?? 'عميل نقدي' }}</div>
    <div><strong>الهاتف:</strong> {{ $order->customer?->primaryPhone() ?? '—' }}</div>

    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th style="text-align: right;">الصنف</th>
                <th class="text-center">الكمية</th>
                <th class="text-left">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td class="text-center">{{ format_qty($item->quantity) }}</td>
                    <td class="text-left">{{ format_money($item->total_price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="double-divider"></div>

    <table>
        <tr>
            <td>الإجمالي:</td>
            <td class="text-left bold">{{ format_money($order->total_amount) }}</td>
        </tr>
        @if($order->discount_amount > 0)
            <tr>
                <td>الخصم:</td>
                <td class="text-left">-{{ format_money($order->discount_amount) }}</td>
            </tr>
        @endif
        <tr class="big-total">
            <td>الصافي المطلوب:</td>
            <td class="text-left">{{ format_money($order->final_amount) }}</td>
        </tr>
        <tr>
            <td>المدفوع:</td>
            <td class="text-left bold">{{ format_money($order->paid_amount) }}</td>
        </tr>
        <tr class="bold">
            <td>المتبقي:</td>
            <td class="text-left">{{ format_money($order->remaining_amount) }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <div class="text-center footer">
        <div>{{ setting('invoice_footer', 'شكراً لزيارتكم ونسعد بخدمتكم دائماً!') }}</div>
        <div>صادر: {{ date('d/m/Y H:i') }}</div>
    </div>
</body>
</html>
