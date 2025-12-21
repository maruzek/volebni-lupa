<?php

namespace App\Models;

use Clickbar\Magellan\Data\Geometries\Geometry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class District extends Model
{
    protected $fillable = [
        'election_id',
        'region_code',
        'region_name',
        'county_code',
        'county_name',
        'municipality_code',
        'municipality_name',
        'city_district_code',    // kod_mco
        'city_district_name',    // naz_mco
        'district_code',
        'district_number',
        'identifier',
        'geometry',
    ];

    protected function casts(): array
    {
        return [
            'geometry' => Geometry::class,
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function districtResult(): HasOne
    {
        return $this->hasOne(DistrictResult::class);
    }

    public function partyResults(): HasMany
    {
        return $this->hasMany(PartyResult::class);
    }

    /**
     * Get the winning party for this district
     */
    public function getWinnerAttribute(): ?ElectionParty
    {
        return $this->partyResults()
            ->orderByDesc('votes')
            ->first()
            ?->electionParty;
    }

    /**
     * Check if this district is in a city with city districts (MCO)
     */
    public function hasCityDistrict(): bool
    {
        return !empty($this->city_district_code);
    }

    /**
     * Get display name (includes city district if present)
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->city_district_name) {
            return "{$this->municipality_name} - {$this->city_district_name}";
        }

        return $this->municipality_name;
    }
}
