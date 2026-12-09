<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /** @var array<string, class-string<PaymentGateway>> */
    private array $drivers = [
        'mock' => MockGateway::class,
        'payment_on_arrival' => PaymentOnArrivalGateway::class,
        'benefit_gateway' => BenefitGateway::class,
        'benefit_pay' => BenefitPayGateway::class,
        'credimax' => CrediMaxGateway::class,
    ];

    public function resolve(string $code): PaymentGateway
    {
        if (! isset($this->drivers[$code])) {
            throw new InvalidArgumentException("Unsupported payment gateway [{$code}].");
        }

        if (! config("payments.gateways.{$code}.enabled", false)) {
            throw new InvalidArgumentException("Payment gateway [{$code}] is disabled.");
        }

        return app($this->drivers[$code]);
    }

    /**
     * @return list<PaymentGateway>
     */
    public function enabled(): array
    {
        $list = [];

        foreach (array_keys($this->drivers) as $code) {
            if (config("payments.gateways.{$code}.enabled", false)) {
                $list[] = app($this->drivers[$code]);
            }
        }

        return $list;
    }
}
