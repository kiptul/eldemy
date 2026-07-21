<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'course_id',
        'order_id',
        'snap_token',
        'amount',
        'status',
        'payment_type'
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    public function scopePaid($query)
    {
        return $query->whereIn('status', PurchaseStatus::accessGrantingValues());
    }

    public function isPaid(): bool
    {
        return in_array($this->status, PurchaseStatus::accessGrantingValues(), true);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
