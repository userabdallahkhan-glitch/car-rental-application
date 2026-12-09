<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use RuntimeException;

class BenefitPayGateway implements PaymentGateway
{
    public function code(): string
    {
        return 'benefit_pay';
    }

    public function label(): string
    {
        return 'BenefitPay (Wallet)';
    }

    public function initiate(Booking $booking): array
    {
        throw new RuntimeException('BenefitPay requires merchant credentials in .env (BENEFIT_PAY_MERCHANT_ID, BENEFIT_PAY_SECRET_KEY).');
    }

    public function handleCallback(Request $request): array
    {
        throw new RuntimeException('BenefitPay callback requires merchant secret verification.');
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
