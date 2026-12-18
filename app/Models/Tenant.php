<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = ['room_id', 'room_name', 'name', 'phone', 'email', 'started_at', 'moved_out_at', 'contract_ends_at', 'due_day', 'monthly_rent', 'contract_duration_months', 'renewal_decision', 'source'];

    protected function casts(): array
    {
        return ['started_at' => 'date', 'moved_out_at' => 'date', 'contract_ends_at' => 'date', 'monthly_rent' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
