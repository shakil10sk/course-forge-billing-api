<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number ?? '#'.$invoice->id }} · {{ config('app.name') }}</title>
    <style>
        @page { margin: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #0f172a;
            font-size: 11px;
            margin: 0;
            padding: 0;
            background: #f4f1ec;
        }

        .sheet { background: #ffffff; padding: 0; }

        /* Slate header bar with monospace wordmark + accent */
        .top-bar {
            background: #0f172a;
            color: #f4f1ec;
            padding: 22px 48px;
            position: relative;
        }
        .wordmark {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin: 0;
        }
        .wordmark .glyph { color: #f59e0b; padding-right: 6px; }
        .doc-meta {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9px;
            color: #94a3b8;
            margin-top: 4px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .doc-stamp {
            position: absolute;
            top: 22px;
            right: 48px;
            text-align: right;
        }
        .doc-stamp .label {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9px;
            color: #94a3b8;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }
        .doc-stamp .number {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 16px;
            color: #f4f1ec;
            font-weight: bold;
            margin-top: 2px;
        }

        /* Status pill */
        .pill {
            display: inline-block;
            padding: 3px 10px;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            border-radius: 999px;
            margin-top: 8px;
        }
        .pill-paid { background: #fef3c7; color: #78350f; }
        .pill-open { background: #e0e7ff; color: #3730a3; }
        .pill-void { background: #fee2e2; color: #991b1b; }

        /* Body block — amber rule on left, generous padding */
        .body {
            border-left: 4px solid #f59e0b;
            padding: 36px 48px 24px 44px;
        }

        .label {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9px;
            color: #64748b;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin: 0 0 4px;
        }
        .value { font-size: 13px; color: #0f172a; font-weight: bold; margin: 0 0 16px; }

        /* Two-column billed-to / dates */
        .columns { width: 100%; margin-bottom: 28px; }
        .columns td { vertical-align: top; padding: 0; }

        /* Line items table */
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th {
            text-align: left;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9px;
            color: #64748b;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 8px 0;
            border-bottom: 1px solid #0f172a;
        }
        table.items td {
            padding: 14px 0;
            font-size: 12px;
            color: #0f172a;
            border-bottom: 1px dotted #cbd5e1;
        }
        table.items td.num, table.items th.num { text-align: right; }

        /* Total band */
        .totals { margin-top: 24px; }
        .totals .row { padding: 6px 0; border-bottom: 1px dotted #cbd5e1; }
        .totals .row td { padding: 6px 0; font-size: 12px; }
        .totals .row td.label { color: #64748b; font-family: 'DejaVu Sans Mono', monospace; font-size: 9px; letter-spacing: 0.08em; text-transform: uppercase; }
        .totals .row td.amount { text-align: right; color: #0f172a; }
        .totals .grand {
            background: #0f172a;
            color: #f4f1ec;
        }
        .totals .grand td {
            padding: 14px 16px;
            border: 0;
            font-size: 14px;
        }
        .totals .grand td.label {
            color: #f59e0b;
            font-family: 'DejaVu Sans Mono', monospace;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            font-size: 11px;
        }
        .totals .grand td.amount {
            text-align: right;
            font-weight: bold;
            font-size: 18px;
            color: #f4f1ec;
        }

        /* Note + footer */
        .note {
            margin-top: 32px;
            padding: 16px 18px;
            background: #fef3c7;
            border-left: 3px solid #f59e0b;
            color: #78350f;
            font-size: 11px;
            line-height: 1.6;
        }

        .footer {
            background: #0f172a;
            color: #94a3b8;
            padding: 16px 48px;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .footer .accent { color: #f59e0b; }
    </style>
</head>
<body>
<div class="sheet">

    <div class="top-bar">
        <div class="wordmark"><span class="glyph">▸</span>{{ config('app.name') }} · billing</div>
        <div class="doc-meta">issued {{ optional($invoice->issued_at)->format('Y-m-d') ?? '—' }} · {{ strtoupper($invoice->currency) }}</div>
        <div class="doc-stamp">
            <div class="label">Invoice</div>
            <div class="number">{{ $invoice->number ?? str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>
    </div>

    <div class="body">

        <table class="columns">
            <tr>
                <td width="50%">
                    <p class="label">Billed to</p>
                    <p class="value">{{ $invoice->user->name }}</p>
                    <p style="margin: 0; color: #475569;">{{ $invoice->user->email }}</p>
                </td>
                <td width="50%" align="right">
                    <p class="label">Status</p>
                    @php
                        $statusClass = match ($invoice->status->value) {
                            'paid' => 'pill-paid',
                            'open', 'draft' => 'pill-open',
                            default => 'pill-void',
                        };
                    @endphp
                    <span class="pill {{ $statusClass }}">{{ $invoice->status->label() }}</span>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="num">Period</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ config('app.name') }} subscription</strong><br>
                        <span style="color: #64748b; font-size: 10px;">Recurring access to the platform and metered API surface</span>
                    </td>
                    <td class="num" style="color: #64748b; font-size: 11px;">
                        {{ optional($invoice->issued_at)->format('M Y') ?? '—' }}
                    </td>
                    <td class="num">{{ $invoice->amountFormatted() }}</td>
                </tr>
            </tbody>
        </table>

        <table class="totals" width="100%">
            <tr class="row">
                <td class="label">Subtotal</td>
                <td class="amount">{{ $invoice->amountFormatted() }}</td>
            </tr>
            @if ($invoice->amount_paid_cents !== $invoice->amount_cents)
                <tr class="row">
                    <td class="label">Paid</td>
                    <td class="amount">{{ number_format($invoice->amount_paid_cents / 100, 2) }} {{ strtoupper($invoice->currency) }}</td>
                </tr>
            @endif
            <tr class="grand">
                <td class="label">Total due</td>
                <td class="amount">{{ $invoice->amountFormatted() }}</td>
            </tr>
        </table>

        @if ($invoice->paid_at)
            <div class="note">
                <strong>Paid in full</strong> on {{ $invoice->paid_at->toFormattedDateString() }}. No further action required.
            </div>
        @elseif ($invoice->status->value === 'open')
            <div class="note">
                <strong>Payment due.</strong> Stripe will retry your card automatically over the next few days. Update your payment method to avoid interruption.
            </div>
        @endif

    </div>

    <div class="footer">
        {{ config('app.name') }} · billing@courseforge.test · <span class="accent">stripe-id</span> {{ $invoice->stripe_invoice_id }}
    </div>

</div>
</body>
</html>
