<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة أمر شغل {{ $order->order_number }}</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        body {
            font-family: 'Cairo', system-ui, sans-serif;
            direction: rtl;
            text-align: right;
            color: #1e293b;
            margin: 0;
            padding: 0;
            font-size: 13px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #d97706;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .logo-box h1 {
            margin: 0;
            font-size: 22px;
            color: #b45309;
        }
        .logo-box p {
            margin: 4px 0 0;
            color: #64748b;
            font-size: 11px;
        }
        .invoice-meta {
            text-align: left;
        }
        .invoice-meta h2 {
            margin: 0;
            font-size: 18px;
            color: #0f172a;
        }
        .invoice-meta p {
            margin: 3px 0 0;
            font-size: 12px;
            color: #475569;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            background: #fffbeb;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #fef3c7;
            margin-bottom: 20px;
        }
        .info-item {
            margin-bottom: 4px;
        }
        .info-label {
            font-weight: bold;
            color: #92400e;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.items-table th {
            background-color: #f1f5f9;
            color: #334155;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            text-align: right;
        }
        table.items-table td {
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            font-size: 12px;
        }
        table.items-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 25px;
        }
        .totals-table {
            width: 320px;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-table tr.grand-total td {
            font-size: 15px;
            font-weight: bold;
            color: #b45309;
            border-top: 2px solid #d97706;
            border-bottom: 2px solid #d97706;
        }
        .terms-box {
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
            font-size: 11px;
            color: #64748b;
        }
        .print-btn-bar {
            background: #f8fafc;
            padding: 10px 20px;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }
        .btn {
            background: #d97706;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            border: none;
            display: inline-block;
            margin: 0 5px;
        }
        @media print {
            .print-btn-bar { display: none; }
        }
    </style>
</head>
<body>
    <div class="print-btn-bar">
        <button class="btn" onclick="window.print()">طباعة الفاتورة (A4)</button>
        @if($order->customer?->whatsappPhone())
            <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/[^0-9]/', '', $order->customer->whatsappPhone()) }}&text={{ urlencode('فاتورة أمر شغل ' . $order->order_number . ' بمبلغ ' . format_money($order->final_amount)) }}" target="_blank" class="btn" style="background:#25D366;">إرسال عبر واتساب</a>
        @endif
    </div>

    <div class="header">
        <div class="logo-box">
            <h1>{{ setting('business_name', 'معرض وورشة الأثاث') }}</h1>
            <p>{{ setting('address', 'العنوان الرئيسي') }} | هاتف: {{ setting('phone', '01000000000') }}</p>
            @if(setting('tax_number'))
                <p>الرقم الضريبي: {{ setting('tax_number') }}</p>
            @endif
        </div>
        <div class="invoice-meta">
            <h2>أمر شغل / فاتورة</h2>
            <p><strong>رقم الفاتورة:</strong> {{ $order->order_number }}</p>
            <p><strong>التاريخ:</strong> {{ format_date($order->order_date) }}</p>
            <p><strong>موعد التسليم:</strong> {{ format_date($order->expected_delivery_date) }}</p>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-item">
            <span class="info-label">العميل:</span> {{ $order->customer?->name ?? 'عميل نقدي' }}
        </div>
        <div class="info-item">
            <span class="info-label">الهاتف:</span> {{ $order->customer?->primaryPhone() ?? '—' }}
        </div>
        <div class="info-item">
            <span class="info-label">نوع الطلب:</span> {{ $order->typeLabel() }}
        </div>
        <div class="info-item">
            <span class="info-label">العنوان:</span> {{ $order->customer?->address ?? '—' }}
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 40px; text-align: center;">#</th>
                <th>بيان الصنف والمواصفات</th>
                <th style="width: 80px; text-align: center;">الكمية</th>
                <th style="width: 100px; text-align: left;">سعر الوحدة</th>
                <th style="width: 110px; text-align: left;">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $idx => $item)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->item_name }}</strong>
                        @if($item->notes)<br><small style="color: #64748b;">{{ $item->notes }}</small>@endif
                    </td>
                    <td style="text-align: center;">{{ format_qty($item->quantity) }}</td>
                    <td style="text-align: left;">{{ format_money($item->unit_price, false) }}</td>
                    <td style="text-align: left; font-weight: bold;">{{ format_money($item->total_price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-section">
        <table class="totals-table">
            <tr>
                <td>إجمالي الأصناف:</td>
                <td style="text-align: left; font-weight: bold;">{{ format_money($order->total_amount) }}</td>
            </tr>
            @if($order->discount_amount > 0)
                <tr>
                    <td style="color: #dc2626;">الخصم الممنوح:</td>
                    <td style="text-align: left; color: #dc2626;">-{{ format_money($order->discount_amount) }}</td>
                </tr>
            @endif
            <tr class="grand-total">
                <td>المبلغ الصافي:</td>
                <td style="text-align: left;">{{ format_money($order->final_amount) }}</td>
            </tr>
            <tr>
                <td style="color: #059669;">المدفوع (عربون / دفعات):</td>
                <td style="text-align: left; color: #059669; font-weight: bold;">{{ format_money($order->paid_amount) }}</td>
            </tr>
            <tr style="font-weight: bold;">
                <td style="color: #d97706;">المتبقي عند التسليم:</td>
                <td style="text-align: left; color: #d97706;">{{ format_money($order->remaining_amount) }}</td>
            </tr>
        </table>
    </div>

    @if($order->notes)
        <div style="background: #f8fafc; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 11px;">
            <strong>ملاحظات:</strong> {{ $order->notes }}
        </div>
    @endif

    <div class="terms-box">
        <strong>شروط وأحكام الورشة والمعرض:</strong><br>
        {{ setting('invoice_terms', 'المعاينة عند الاستلام، ولا يتم تسليم المنتجات إلا بعد سداد كامل الحساب المستحق. شكراً لثقتكم بنا!') }}
    </div>
</body>
</html>
