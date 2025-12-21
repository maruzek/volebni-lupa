import { District } from '@/types/District';
import { Election } from '@/types/Election';
import { Mode } from '@/types/ModeEnum';
import { Feature, GeoJsonObject } from 'geojson';
import {
    LatLngExpression,
    Layer,
    GeoJSON as LeafletGeoJSON,
    StyleFunction,
} from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useMemo, useRef } from 'react';
import {
    GeoJSON as GeoJSONLayer,
    MapContainer,
    TileLayer,
    useMap,
} from 'react-leaflet';

const stringToColor = (str: string) => {
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = str.charCodeAt(i) + ((hash << 5) - hash);
    }
    const c = (hash & 0x00ffffff).toString(16).toUpperCase();
    return '#' + '00000'.substring(0, 6 - c.length) + c;
};

type MapPageProps = {
    districts: District[];
    election: Election;
    mode: Mode;
};

const MapPage = ({ districts, election, mode }: MapPageProps) => {
    const center: LatLngExpression = [49.8175, 15.473];
    const geoJsonRef = useRef<LeafletGeoJSON | null>(null);
    console.log(districts, election, mode);

    const geoJsonData = useMemo(() => {
        if (!districts || districts.length === 0) return null;

        const features = districts.map((district) => {
            const winner = district.party_results?.[0];

            const color =
                winner?.election_party?.party?.color ||
                (winner?.election_party?.name
                    ? stringToColor(winner.election_party.name)
                    : '#cccccc');

            return {
                type: 'Feature',
                geometry: district.geometry,
                properties: {
                    id: district.id,
                    name: `${district.municipality_name} ${district.city_district_name ? '- ' + district.city_district_name : ''}`,
                    winner_name: winner?.election_party?.name || 'Bez hlasů',
                    winner_votes: winner?.votes || 0,
                    winner_color: color,
                },
            } as Feature;
        });

        return {
            type: 'FeatureCollection',
            features: features,
        } as GeoJsonObject;
    }, [districts]);

    const MapEvents = () => {
        const map = useMap();

        useEffect(() => {
            if (!geoJsonData || !map || !geoJsonRef.current) return;

            setTimeout(() => {
                try {
                    const bounds = geoJsonRef.current?.getBounds();
                    if (bounds && bounds.isValid()) {
                        map.fitBounds(bounds, { padding: [50, 50] });
                    }
                } catch (e) {
                    console.warn('Could not fit bounds', e);
                }
            }, 100);
        }, [map]);

        return null;
    };

    const styleFeature: StyleFunction = (feature?: Feature) => {
        return {
            fillColor: feature?.properties?.winner_color || '#cccccc',
            weight: 1,
            opacity: 1,
            color: 'white',
            fillOpacity: 0.7,
        };
    };

    const onEachFeature = (feature: Feature, layer: Layer) => {
        const p = feature.properties;
        if (p) {
            layer.bindTooltip(
                `
                <div class="font-bold">${p.name}</div>
                <div>${p.winner_name}</div>
                <div class="text-xs text-gray-500">${p.winner_votes} hlasů</div>
            `,
                { sticky: true },
            );
        }
    };

    return (
        <div className="flex h-screen w-full">
            <MapContainer
                center={center}
                zoom={8}
                style={{ height: '100%', width: '100%' }}
            >
                <TileLayer
                    url="https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png"
                    attribution='&copy; <a href="https://carto.com/attributions">CARTO</a>'
                />

                <MapEvents />

                {geoJsonData && (
                    <GeoJSONLayer
                        data={geoJsonData}
                        ref={geoJsonRef}
                        style={styleFeature}
                        onEachFeature={onEachFeature}
                    />
                )}
            </MapContainer>

            <div className="absolute top-4 right-4 z-[1000] w-80 rounded-lg bg-white p-4 shadow-lg">
                <h2 className="mb-2 text-lg font-bold">{election.name}</h2>
                <p className="text-sm text-gray-600">
                    Zobrazeno {districts.length} okrsků.
                </p>
                <div className="mt-4 text-xs text-gray-400">
                    Režim: {mode === Mode.Winner ? 'vítězové' : mode}
                </div>
            </div>
        </div>
    );
};

export default MapPage;
