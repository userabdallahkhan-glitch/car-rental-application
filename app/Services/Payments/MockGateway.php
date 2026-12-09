<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class MockGateway implements PaymentGateway
{
    public function code(): string
    {
        return 'mock';
    }

    public function label(): string
    {
        return 'Card / Debit Sandbox (Mock Gateway)';
    }

    public function initiate(Booking $booking): array
    {
        $reference = 'MOCK-'.Str::upper(Str::random(10));

        $transaction = PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'gateway' => $this->code(),
            'reference' => $reference,
            'amount' => $booking->total,
            'currency' => 'BHD',
            'status' => 'initiated',
            'raw_response' => ['initiated_at' => now()->toIso8601String()],
        ]);

        return [
            'redirect_url' => route('payments.mock.show', $transaction->reference),
            'transaction' => $transaction,
        ];
    }

    public function handleCallback(Request $request): array
    {
        $reference = (string) $request->input('reference');
        $status = (string) $request->input('status', 'failed');
        $amount = (int) $request->input('amount', 0);
        $signature = (string) $request->input('signature', '');

        $expected = $this->sign($reference, $status, $amount);

        if (! hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid payment callback signature.');
        }

        return [
            'success' => $status === 'paid',
            'reference' => $reference,
            'amount' => $amount,
            'raw' => $request->all(),
        ];
    }

    public function verify(PaymentTransaction $transaction): bool
    {
        return $transaction->status === 'paid';
    }

    public function refund(PaymentTransaction $transaction, int $amountFils, ?string $reason = null): bool
    {
        if ($transaction->status !== 'paid' || $amountFils <= 0 || $amountFils > $transaction->amount) {
            return false;
        }

        $transaction->update([
            'status' => 'refunded',
            'raw_response' => array_merge($transaction->raw_response ?? [], [
                'refunded_amount' => $amountFils,
                'refund_reason' => $reason,
                'refunded_at' => now()->toIso8601String(),
            ]),
        ]);

        return true;
    }

    public function sign(string $reference, string $status, int $amount): string
    {
        $secret = (string) config('payments.gateways.mock.secret', 'prima-mock-secret');

        return hash_hmac('sha256', "{$reference}|{$status}|{$amount}", $secret);
    }
}
