<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'price', 'description', 'ac_type', 'bathroom', 'size_m2', 'floor'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'size_m2' => 'float'];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function getIsOccupiedAttribute(): bool
    {
        return $this->tenants()->whereNull('moved_out_at')->exists();
    }
}
