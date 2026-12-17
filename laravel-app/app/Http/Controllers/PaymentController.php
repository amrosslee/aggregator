<?php

namespace App\Http\Controllers;

use Nafezly\Payments\Interfaces\PaymentInterface;

class PaymentController extends Controller
{
    private PaymentInterface $paymentInterface;

    public function pay(): mixed
    {
        $parameters = [
            'id' => 13,
            'first_name' => 'Mr.',
            'last_name' => 'Passenger',
            'email' => '1@2.com',
            'phone' => '01010101010',
            'currency' => 'USD',
            'amount' => '100',
            'payment_service' => 'PayPal',
        ];
        $this->setPaymentInterface($parameters['payment_service']);

        return $this->paymentInterface->pay(
            $parameters['amount'],
            $parameters['id'],
            $parameters['first_name'],
            $parameters['last_name'],
            $parameters['email'],
            $parameters['phone'],
        );
    }

    public function paymentVerify() {}

    private function setPaymentInterface(string $paymentServiceId): void
    {
        static $paymentServices = [
            'PAYMOB' => 'PaymobPayment',
            'HYPERPAY' => 'HyperPayPayment',
            'KASHIER' => 'KashierPayment',
            'FAWRY' => 'FawryPayment',
            'PayPal' => 'PayPalPayment',
            'THAWANI' => 'ThawaniPayment',
            'TAP' => 'TapPayment',
            'OPAY' => 'OpayPayment',
            'PAYMOB_WALLET' => 'PaymobWalletPayment', // (vodaphone-cash,orange-money,etisalat-cash,we-cash,meza-wallet) - test phone 01010101010 ,PIN & OTP IS 123456
            'Paytabs' => 'PaytabsPayment',
            'Binance' => 'BinancePayment',
            'NowPayments' => 'NowPaymentsPayment',
            'Payeer' => 'PayeerPayment',
            'Perfectmoney' => 'PerfectMoneyPayment',
            'TELR' => 'TelrPayment',
            'CLICKPAY' => 'ClickPayPayment',
            'COINPAYMENTS' => 'CoinPaymentsPayment',
            'BigPay' => 'BigPayPayment',
        ];
        $class = "Nafezly\Payments\Classes\\".$paymentServices[$paymentServiceId];
        $this->paymentInterface = new $class;
    }
}
