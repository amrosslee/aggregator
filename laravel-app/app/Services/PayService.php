<?php

namespace App\Services;

use Nafezly\Payments\Interfaces\PaymentInterface;

class PayService
{
    public function __invoke(PaymentInterface $payemnt): bool
    {
        return true;
    }
}
