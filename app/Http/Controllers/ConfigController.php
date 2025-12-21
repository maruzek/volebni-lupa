<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ConfigController extends Controller
{
    public function index(Request $request)
    {
        $elections = DB::table('elections')->get();
        // $locations = DB::table('districts')
        //     ->select('municipality_name', 'city_district_name')
        //     ->distinct()
        //     ->orderBy('municipality_name')
        //     ->orderBy('city_district_name')
        //     ->get()
        //     ->map(function ($item) {
        //         // If there is a city district (like Praha 1), show both or just the district
        //         // Adjust this logic based on how you want it displayed in the UI
        //         $name = $item->city_district_name
        //             ? "{$item->municipality_name} - {$item->city_district_name}"
        //             : $item->municipality_name;

        //         return [
        //             'label' => $name,
        //             'municipality' => $item->municipality_name,
        //             'district' => $item->city_district_name,
        //         ];
        //     });

        // dd($locations[0]);

        return Inertia::render('ViewConfigPage', ["elections" => $elections]);
    }

    public function search(Request $request)
    {
        $search = $request->query('q');

        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $locations = DB::table('districts')
            ->select('municipality_name', 'city_district_name')
            ->where('municipality_name', 'ILIKE', "%{$search}%")
            ->orWhere('city_district_name', 'ILIKE', "%{$search}%")
            // ->distinct()
            ->groupBy('municipality_name', 'city_district_name')
            // ->orderBy('municipality_name')
            // ->orderBy('city_district_name')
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
                    'value' => $name, // Unique identifier
                ];
            });

        return response()->json($locations);
    }
}
