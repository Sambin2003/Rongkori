<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Payment Gateway Interface for future automatic gateway integrations
 * (e.g. SSLCommerz, bKash PGW, Nagad PGW) using server-side webhook verification.
 */
interface PaymentGatewayInterface
{
    public function code(): string;

    public function initiatePayment(array $order, array $customer): array;

    public function verifyCallback(array $payload, array $headers): array;
}
