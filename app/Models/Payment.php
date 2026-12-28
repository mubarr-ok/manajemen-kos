<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'amount', 'period', 'paid_at', 'note', 'import_batch_id', 'source', 'tenant_name', 'room_name'];

    protected static function booted(): void
    {
        // Capture once for manual entries, imports and seeders alike.
        static::creating(function (Payment $payment) {
            $payment->due_date = $payment->tenant?->dueDateFor($payment->period);
        });
    }

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'date', 'due_date' => 'immutable_date'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
