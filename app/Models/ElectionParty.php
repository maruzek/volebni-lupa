<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionParty extends Model
{
    protected $fillable = [
        'election_id',
        'election_number',
        'name',
        'abbreviation',
        'is_coalition',
        'member_count',
    ];

    protected function casts(): array
    {
        return [
            'is_coalition' => 'boolean',
            'member_count' => 'integer',
            'election_number' => 'integer',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    /**
     * Member parties (for coalitions, multiple; for standalone, single)
     */
    public function memberParties(): BelongsToMany
    {
        return $this->belongsToMany(Party::class, 'election_coalition_members');
    }

    /**
     * Get the display color (from first member party or default)
     */
    public function getColorAttribute(): string
    {
        return $this->memberParties->first()?->color ?? '#808080';
    }

    public function partyResults(): HasMany
    {
        return $this->hasMany(PartyResult::class);
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }
}
