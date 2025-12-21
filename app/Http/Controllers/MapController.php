<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Election;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MapController extends Controller
{
    public function index(Request $request)
    {
        $electionId = $request->input('election_id');
        $selectedLocations = $request->input('selected_locations', '');
        $mode = $request->input('mode', 'winner');

        $election = Election::findOrFail($electionId);

        $locationNames = array_filter(explode(',', $selectedLocations));

        $districts = District::query()
            ->where('election_id', $electionId)
            ->where(function ($query) use ($locationNames) {
                $query->whereIn('municipality_name', $locationNames)
                    ->orWhereIn('city_district_name', $locationNames);
            })
            ->with(['partyResults' => function ($query) {
                $query->orderByDesc('votes');
            }, 'partyResults.electionParty.party'])
            ->get()
            ->map(function ($district) {
                $district->geojson = json_decode($district->geojson);
                return $district;
            });

        return Inertia::render('MapPage', [
            'election' => $election,
            'districts' => $districts,
            'mode' => $mode,
        ]);
    }
}
