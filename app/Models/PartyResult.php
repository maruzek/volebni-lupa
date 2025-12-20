<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartyResult extends Model
{
    protected $fillable = [
        'district_id',
        'election_party_id',
        'votes',
    ];

    protected function casts(): array
    {
        return [
            'votes' => 'integer',
        ];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function electionParty(): BelongsTo
    {
        return $this->belongsTo(ElectionParty::class);
    }

    /**
     * Vote percentage in this district
     */
    public function getPercentageAttribute(): float
    {
        $validVotes = $this->district->districtResult?->valid_votes ?? 0;

        if ($validVotes === 0) {
            return 0;
        }

        return round(($this->votes / $validVotes) * 100, 2);
    }
}
