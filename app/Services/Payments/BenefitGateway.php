<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use RuntimeException;

class BenefitGateway implements PaymentGateway
{
    public function code(): string
    {
        return 'benefit_gateway';
    }

    public function label(): string
    {
        return 'Benefit Gateway (Bahrain Debit Cards)';
    }

    public function initiate(Booking $booking): array
    {
        throw new RuntimeException('Benefit Gateway requires merchant credentials in .env (BENEFIT_MERCHANT_ID, BENEFIT_TERMINAL_ID, BENEFIT_RESOURCE_KEY).');
    }

    public function handleCallback(Request $request): array
    {
        throw new RuntimeException('Benefit Gateway callback requires merchant resource key decryption.');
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
