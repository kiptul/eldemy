<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /**
     * Status lama tetap dibaca selama data produksi belum dinormalisasi.
     * Semua transaksi baru harus memakai nilai enum di atas.
     *
     * @return list<string>
     */
    public static function accessGrantingValues(): array
    {
        return [
            self::Paid->value,
            'settlement',
            'success',
            'capture',
        ];
    }
}
