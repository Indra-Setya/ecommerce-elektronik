<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case VirtualAccountBca = 'va_bca';
    case VirtualAccountMandiri = 'va_mandiri';
    case VirtualAccountBni = 'va_bni';
    case Qris = 'qris';
    case EwalletGopay = 'ewallet_gopay';
    case EwalletOvo = 'ewallet_ovo';
    case CreditCardInstallment = 'cc_installment';

    public function label(): string
    {
        return match ($this) {
            self::VirtualAccountBca => 'BCA Virtual Account',
            self::VirtualAccountMandiri => 'Mandiri Virtual Account',
            self::VirtualAccountBni => 'BNI Virtual Account',
            self::Qris => 'QRIS (Semua E-Wallet & Mobile Banking)',
            self::EwalletGopay => 'GoPay',
            self::EwalletOvo => 'OVO',
            self::CreditCardInstallment => 'Kartu Kredit / Cicilan 0%',
        };
    }

    public function feeAmount(): int
    {
        return match ($this) {
            self::VirtualAccountBca, self::VirtualAccountMandiri, self::VirtualAccountBni => 4000,
            self::Qris => 0,
            self::EwalletGopay, self::EwalletOvo => 2500,
            self::CreditCardInstallment => 0,
        };
    }

    public function bankPrefix(): string
    {
        return match ($this) {
            self::VirtualAccountBca => '8801',
            self::VirtualAccountMandiri => '8902',
            self::VirtualAccountBni => '8703',
            default => '',
        };
    }
}
