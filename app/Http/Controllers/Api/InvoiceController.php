<?php

namespace App\Http\Controllers\Api;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::query()->latest('issued_at');

        if ($status = $request->input('status')) {
            $query->where('status', InvoiceStatus::from($status));
        }

        $invoices = $query->paginate(20)->through(fn (Invoice $invoice) => $this->present($invoice));

        return response()->json($invoices);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        return response()->json(['data' => $this->present($invoice)]);
    }

    public function download(Invoice $invoice)
    {
        // Prefer Stripe's hosted PDF when available — it's the canonical receipt.
        if ($invoice->pdf_url) {
            return $this->streamRemotePdf($invoice);
        }

        // Fallback: render locally with dompdf.
        $pdf = Pdf::loadView('invoices.pdf', ['invoice' => $invoice->load('user')]);

        return $pdf->download($this->filename($invoice));
    }

    protected function streamRemotePdf(Invoice $invoice): StreamedResponse
    {
        $filename = $this->filename($invoice);

        return response()->stream(function () use ($invoice) {
            $response = Http::timeout(15)->get($invoice->pdf_url);
            echo $response->body();
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    protected function filename(Invoice $invoice): string
    {
        return ($invoice->number ?? "invoice-{$invoice->id}").'.pdf';
    }

    protected function present(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'status' => $invoice->status->value,
            'amount' => $invoice->amountFormatted(),
            'amount_cents' => $invoice->amount_cents,
            'currency' => $invoice->currency,
            'issued_at' => $invoice->issued_at,
            'paid_at' => $invoice->paid_at,
            'hosted_invoice_url' => $invoice->hosted_invoice_url,
            'pdf_url' => $invoice->pdf_url,
        ];
    }
}
