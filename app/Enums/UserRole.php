<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Staff = 'staff';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Pelanggan',
            self::Staff => 'Staf Operasional',
            self::Admin => 'Administrator',
        };
    }

    public function isStaffOrAdmin(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }
}
