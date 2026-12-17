<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportRow extends Model
{
    protected $fillable = ['import_batch_id', 'row_number', 'raw_data', 'status', 'reason'];

    protected function casts(): array { return ['raw_data' => 'array']; }

    public function batch(): BelongsTo { return $this->belongsTo(ImportBatch::class, 'import_batch_id'); }
}
