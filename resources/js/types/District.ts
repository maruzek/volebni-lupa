import { PartyResult } from './PartyResult';

export type Geometry = {
    type: 'Polygon' | 'MultiPolygon';
    coordinates: number[][][];
};

export type District = {
    id: number;
    election_id: number;
    region_code: string;
    region_name: string;
    county_code: string;
    county_name: string;
    municipality_code: string;
    municipality_name: string;
    district_code: string;
    geometry: Geometry;
    created_at: string;
    updated_at: string;
    city_district_code: string;
    city_district_name: string;
    district_number: string;
    identifier: string;
    geojson: Geometry | null;
    party_results: PartyResult[];
};
