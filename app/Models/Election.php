<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Election extends Model
{
    protected $fillable = [
        'type',
        'year',
        'date',
        'name',
        'slug',
        'data_prefix',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'year' => 'integer',
        ];
    }

    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    public function electionParties(): HasMany
    {
        return $this->hasMany(ElectionParty::class);
    }
}
