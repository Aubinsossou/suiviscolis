<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerSite extends Model
{
    protected $fillable = ['partner_id', 'name', 'website'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
