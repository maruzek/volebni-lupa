<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ConfigController extends Controller
{
    public function index()
    {
        $elections = DB::table('elections')->get();

        return Inertia::render('ViewConfigPage', ["elections" => $elections]);
    }

    public function searchDistricts(Request $request)
    {
        $search = $request->query('q');

        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $locations = DB::table('districts')
            ->select('municipality_name', 'city_district_name')
            ->where('municipality_name', 'ILIKE', "%{$search}%")
            ->orWhere('city_district_name', 'ILIKE', "%{$search}%")
            ->groupBy('municipality_name', 'city_district_name')
            ->orderByRaw("substring(city_district_name from '^([^0-9]+)')") // Sort by text part
            ->orderByRaw("COALESCE(substring(city_district_name from '([0-9]+)')::integer, 0)") // Sort by number part
            ->orderBy('municipality_name')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $name = $item->city_district_name
                    ? $item->city_district_name
                    : $item->municipality_name;

                return [
                    'value' => $name,
                    'label' => $name,
                ];
            });

        return response()->json($locations);
    }

    public function searchParties(Request $request)
    {
        $search = $request->query('q');

        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $parties = DB::table('parties')
            ->select('id', 'name', 'abbreviation')
            ->where('name', 'ILIKE', "%{$search}%")
            ->orWhere('abbreviation', 'ILIKE', "%{$search}%")
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'value' => $item->id, // Unique identifier
                    'label' => "{$item->name} ({$item->abbreviation})", // Display name
                ];
            });

        return response()->json($parties);
    }
}
