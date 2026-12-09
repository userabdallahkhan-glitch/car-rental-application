<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use RuntimeException;

class CrediMaxGateway implements PaymentGateway
{
    public function code(): string
    {
        return 'credimax';
    }

    public function label(): string
    {
        return 'CrediMax (Credit Cards / Apple Pay)';
    }

    public function initiate(Booking $booking): array
    {
        throw new RuntimeException('CrediMax requires merchant credentials in .env (CREDIMAX_MERCHANT_ID, CREDIMAX_API_PASSWORD).');
    }

    public function handleCallback(Request $request): array
    {
        throw new RuntimeException('CrediMax callback requires MPGS session verification.');
    }

    public function verify(PaymentTransaction $transaction): bool
    {
        return false;
    }

    public function refund(PaymentTransaction $transaction, int $amountFils, ?string $reason = null): bool
    {
        return false;
    }
}
