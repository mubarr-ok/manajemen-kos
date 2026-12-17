<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = ['code', 'user_id', 'filename', 'status', 'valid_rows', 'skipped_rows'];

    public function rows(): HasMany { return $this->hasMany(ImportRow::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
