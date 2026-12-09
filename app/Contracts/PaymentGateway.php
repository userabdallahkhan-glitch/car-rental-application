<?php

namespace App\Contracts;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function code(): string;

    public function label(): string;

    /**
     * @return array{redirect_url?: string, completed?: bool, transaction: PaymentTransaction}
     */
    public function initiate(Booking $booking): array;

    /**
     * @return array{success: bool, reference: string, amount: int, raw: array<string, mixed>}
     */
    public function handleCallback(Request $request): array;

    public function verify(PaymentTransaction $transaction): bool;

    public function refund(PaymentTransaction $transaction, int $amountFils, ?string $reason = null): bool;
}
