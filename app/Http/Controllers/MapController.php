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
        $mode = $request->input('mode', 'winner');

        return match ($mode) {
            'winner' => $this->handleWinnerMode($request),
            'blend' => $this->handleBlendMode($request),
            default => abort(400, 'Invalid mode specified'),
        };
    }

    private function handleWinnerMode(Request $request)
    {
        $electionId = $request->input('election_id');
        $selectedLocations = $request->input('selected_locations', '');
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
            'mode' => 'winner',
        ]);
    }

    private function handleBlendMode(Request $request)
    {
        $electionId = $request->input('election_id');
        $election = Election::findOrFail($electionId);

        $selectedLocations = $request->input('selected_locations', '');
        $locationNames = array_filter(explode(',', $selectedLocations));

        $selectedParties = $request->input('selected_parties', '');
        $partyNumbers = array_filter(explode(',', $selectedParties));

        $electionPartyIds = \App\Models\ElectionParty::where('election_id', $electionId)
            ->whereIn('election_number', $partyNumbers)
            ->pluck('id');

        $districts = District::query()
            ->where('election_id', $electionId)
            ->where(function ($query) use ($locationNames) {
                $query->whereIn('municipality_name', $locationNames)
                    ->orWhereIn('city_district_name', $locationNames);
            })
            ->select('*', DB::raw('ST_AsGeoJSON(geometry) as geojson'))
            ->with('districtResult')
            ->withSum(['partyResults' => function ($query) use ($electionPartyIds) {
                $query->whereIn('election_party_id', $electionPartyIds);
            }], 'votes')
            ->get()
            ->map(function ($district) {
                $district->geojson = json_decode($district->geojson);
                $validVotes = $district->districtResult?->valid_votes ?? 0;
                $selectedVotes = $district->party_results_sum_votes ?? 0;
                $percentage = $validVotes > 0 ? round(($selectedVotes / $validVotes) * 100, 2) : 0;

                $district->blend_stats = [
                    'votes' => $selectedVotes,
                    'valid_votes' => $validVotes,
                    'percentage' => $percentage,
                ];

                return $district;
            });

        return Inertia::render('MapPage', [
            'election' => $election,
            'districts' => $districts,
            'mode' => 'blend',
        ]);
    }
}
