<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Party extends Model
{
    protected $fillable = [
        'registry_number',
        'name',
        'abbreviation',
        'color',
    ];

    /**
     * Election entries where this party participated (standalone or in coalition)
     */
    public function electionParties(): BelongsToMany
    {
        return $this->belongsToMany(ElectionParty::class, 'election_coalition_members');
    }
}
