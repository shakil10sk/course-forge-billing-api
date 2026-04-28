<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number ?? '#'.$invoice->id }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; color: #1a202c; font-size: 12px; margin: 32px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .muted { color: #718096; }
        .row { display: flex; justify-content: space-between; margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f7fafc; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; }
        .total { text-align: right; font-size: 16px; font-weight: 600; padding-top: 16px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; background: #edf2f7; }
        .badge-paid { background: #c6f6d5; color: #22543d; }
    </style>
</head>
<body>
<div class="row">
    <div>
        <h1>{{ config('app.name') }}</h1>
        <div class="muted">billing@courseforge.test</div>
    </div>
    <div style="text-align: right;">
        <div><strong>Invoice {{ $invoice->number ?? '#'.$invoice->id }}</strong></div>
        <div class="muted">Issued {{ optional($invoice->issued_at)->toFormattedDateString() }}</div>
        @if ($invoice->isPaid())
            <div><span class="badge badge-paid">Paid</span></div>
        @else
            <div><span class="badge">{{ $invoice->status->label() }}</span></div>
        @endif
    </div>
</div>

<div class="row">
    <div>
        <div class="muted">Billed to</div>
        <div><strong>{{ $invoice->user->name }}</strong></div>
        <div>{{ $invoice->user->email }}</div>
    </div>
</div>

<table>
    <thead>
    <tr>
        <th>Description</th>
        <th style="text-align: right;">Amount</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>CourseForge subscription — {{ optional($invoice->issued_at)->format('F Y') }}</td>
        <td style="text-align: right;">{{ $invoice->amountFormatted() }}</td>
    </tr>
    </tbody>
</table>

<div class="total">Total: {{ $invoice->amountFormatted() }}</div>

@if ($invoice->paid_at)
    <p class="muted" style="margin-top: 32px;">Paid on {{ $invoice->paid_at->toFormattedDateString() }}.</p>
@endif

</body>
</html>
