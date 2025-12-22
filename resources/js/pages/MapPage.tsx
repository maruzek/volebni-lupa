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

    const { minPercentage, maxPercentage } = useMemo(() => {
        if (mode !== 'blend' || !districts || districts.length === 0) {
            return { minPercentage: 0, maxPercentage: 0 };
        }

        const percentages = districts
            .map((d) => (d as any).blend_stats?.percentage)
            .filter((p: number | undefined) => p !== undefined) as number[];

        if (percentages.length === 0) {
            return { minPercentage: 0, maxPercentage: 0 };
        }

        return {
            minPercentage: Math.min(...percentages),
            maxPercentage: Math.max(...percentages),
        };
    }, [districts, mode]);

    const geoJsonData = useMemo(() => {
        if (!districts || districts.length === 0) return null;

        const features = districts.map((district) => {
            const winner = district.party_results?.[0];

            const color =
                winner?.election_party?.party?.color ||
                (winner?.election_party?.name
                    ? stringToColor(winner.election_party.name)
                    : '#cccccc');

            const blendStats = (district as any).blend_stats;

            return {
                type: 'Feature',
                geometry: district.geometry,
                properties: {
                    id: district.id,
                    name: `${district.municipality_name} ${district.city_district_name ? '- ' + district.city_district_name : ''}`,
                    winner_name: winner?.election_party?.name || 'Bez hlasů',
                    winner_votes: winner?.votes || 0,
                    winner_color: color,
                    blend_stats: blendStats,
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
        if (mode === 'blend') {
            const percentage =
                feature?.properties?.blend_stats?.percentage || 0;
            const MIN_OPACITY = 0.3;
            const MAX_OPACITY = 0.7;

            let fillOpacity = MIN_OPACITY;

            if (maxPercentage > minPercentage) {
                fillOpacity =
                    MIN_OPACITY +
                    ((percentage - minPercentage) /
                        (maxPercentage - minPercentage)) *
                        (MAX_OPACITY - MIN_OPACITY);
            } else if (maxPercentage > 0) {
                fillOpacity =
                    MIN_OPACITY +
                    (percentage / 100) * (MAX_OPACITY - MIN_OPACITY);
            }

            fillOpacity = Math.max(
                MIN_OPACITY,
                Math.min(MAX_OPACITY, fillOpacity),
            );

            return {
                fillColor: '#ff0000', // Or a dynamic color based on the party selection
                fillOpacity: fillOpacity,
                weight: 1,
                color: 'white',
            };
        }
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
        if (!p) return;

        let content = `<div class="font-bold mb-1">${p.name}</div>`;

        if (mode === 'blend' && p.blend_stats) {
            content += `
                <div class="text-sm">Zisk vybraných: <span class="font-bold">${p.blend_stats.percentage} %</span></div>
                <div class="text-xs text-gray-500 mt-1">
                    ${p.blend_stats.votes} z ${p.blend_stats.valid_votes} hlasů
                </div>
            `;
        } else {
            content += `
                <div class="text-sm">${p.winner_name}</div>
                <div class="text-xs text-gray-500 mt-1">${p.winner_votes} hlasů</div>
            `;
        }

        layer.bindTooltip(content, { sticky: true, className: 'p-2' });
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
