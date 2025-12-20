<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistrictResult extends Model
{
    protected $fillable = [
        'district_id',
        'registered_voters',
        'envelopes_issued',
        'envelopes_returned',
        'valid_votes',
    ];

    protected function casts(): array
    {
        return [
            'registered_voters' => 'integer',
            'envelopes_issued' => 'integer',
            'envelopes_returned' => 'integer',
            'valid_votes' => 'integer',
        ];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Voter turnout percentage
     */
    public function getTurnoutAttribute(): float
    {
        if ($this->registered_voters === 0) {
            return 0;
        }

        return round(($this->envelopes_returned / $this->registered_voters) * 100, 2);
    }
}
