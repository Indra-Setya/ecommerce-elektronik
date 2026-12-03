<?php

namespace App\Enums;

enum RmaStatus: string
{
    case Submitted = 'submitted';
    case Reviewing = 'reviewing';
    case Approved = 'approved';
    case InspectingUnit = 'inspecting_unit';
    case ReplacementSent = 'replacement_sent';
    case Refunded = 'refunded';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::Reviewing => 'Ditinjau Tim Teknis',
            self::Approved => 'Disetujui Kirim Unit',
            self::InspectingUnit => 'Unit Diperiksa Lab',
            self::ReplacementSent => 'Unit Pengganti Dikirim',
            self::Refunded => 'Dana Dikembalikan',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }
}
