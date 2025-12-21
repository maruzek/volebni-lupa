<?php

namespace App\Console\Commands;

use App\Models\District;
use App\Models\Election;
use Clickbar\Magellan\IO\Parser\Geojson\GeojsonParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ImportGeoJson extends Command
{
    protected $signature = 'import:geojson 
                            {election : Election slug, e.g., parlamentni-2025}
                            {--file= : Local file path instead of downloading}
                            {--generalized : Use generalized (simplified) geometries}
                            {--debug : Show first feature properties and exit}';

    protected $description = 'Import district boundaries from ČSÚ GeoJSON';

    // ČSÚ ArcGIS Feature Server URLs
    private array $geoJsonUrls = [
        'ps2025' => [
            'full' => 'https://geodata.csu.gov.cz/server/rest/services/Hosted/Volebni_okrsky_2025_gdb/FeatureServer/0/query',
            'generalized' => 'https://geodata.csu.gov.cz/server/rest/services/Hosted/Volebni_okrsky_2025_gdb/FeatureServer/1/query',
        ],
    ];

    public function handle(): int
    {
        $slug = $this->argument('election');
        $election = Election::where('slug', $slug)->first();

        if (!$election) {
            $this->error("Election '{$slug}' not found.");
            return Command::FAILURE;
        }

        $this->info("Importing GeoJSON for: {$election->name}");

        try {
            $geojson = $this->option('file')
                ? $this->loadFromFile($this->option('file'))
                : $this->downloadFromCsu($election);

            if (!$geojson) {
                return Command::FAILURE;
            }

            if ($this->option('debug')) {
                $this->debugFeature($geojson);
                return Command::SUCCESS;
            }

            $this->importFeatures($election, $geojson);

            $this->info('✓ GeoJSON imported successfully.');
            $this->info('Note: Region/county info will be populated during results import.');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Import failed: {$e->getMessage()}");
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Debug: show first feature properties
     */
    private function debugFeature(array $geojson): void
    {
        $feature = $geojson['features'][0] ?? null;

        if (!$feature) {
            $this->error('No features found');
            return;
        }

        $this->info('=== First Feature Properties ===');
        $props = $feature['properties'] ?? [];

        foreach ($props as $key => $value) {
            $this->line("  {$key}: {$value}");
        }

        $this->newLine();
        $this->info('=== Geometry Type ===');
        $this->line("  " . ($feature['geometry']['type'] ?? 'unknown'));
    }

    /**
     * Load GeoJSON from local file
     */
    private function loadFromFile(string $path): ?array
    {
        if (!file_exists($path)) {
            $this->error("File not found: {$path}");
            return null;
        }

        $this->line("Loading from file: {$path}");
        $content = file_get_contents($path);

        return json_decode($content, true);
    }

    /**
     * Download GeoJSON from ČSÚ ArcGIS server
     */
    private function downloadFromCsu(Election $election): ?array
    {
        $dataPrefix = $election->data_prefix;

        if (!isset($this->geoJsonUrls[$dataPrefix])) {
            $this->error("No GeoJSON URL configured for {$dataPrefix}");
            return null;
        }

        $useGeneralized = $this->option('generalized');
        $baseUrl = $useGeneralized
            ? $this->geoJsonUrls[$dataPrefix]['generalized']
            : $this->geoJsonUrls[$dataPrefix]['full'];

        $this->line("Downloading from ČSÚ ({$dataPrefix}, " . ($useGeneralized ? 'generalized' : 'full') . ")...");

        $allFeatures = [];
        $offset = 0;
        $batchSize = 2000;

        do {
            $this->line("Fetching records {$offset} - " . ($offset + $batchSize) . "...");

            /** @var \Illuminate\Http\Client\Response $response */
            $response = Http::timeout(120)->get($baseUrl, [
                'where' => '1=1',
                'outFields' => '*',
                'f' => 'geojson',
                'resultOffset' => $offset,
                'resultRecordCount' => $batchSize,
            ]);

            if (!$response->successful()) {
                $this->error("HTTP error: {$response->status()}");
                return null;
            }

            $data = $response->json();

            if (!isset($data['features'])) {
                $this->error("Invalid response - no features found");
                return null;
            }

            $featuresCount = count($data['features']);
            $allFeatures = array_merge($allFeatures, $data['features']);

            $this->line("  Retrieved {$featuresCount} features (total: " . count($allFeatures) . ")");

            $offset += $batchSize;
            $hasMore = $featuresCount === $batchSize;
        } while ($hasMore);

        return [
            'type' => 'FeatureCollection',
            'features' => $allFeatures,
        ];
    }

    /**
     * Import features into database
     */
    private function importFeatures(Election $election, array $geojson): void
    {
        $features = $geojson['features'] ?? [];
        $total = count($features);

        $this->line("Importing {$total} districts...");

        // Clear existing districts for this election
        $deleted = District::where('election_id', $election->id)->delete();
        if ($deleted > 0) {
            $this->warn("Deleted {$deleted} existing districts.");
        }

        $bar = $this->output->createProgressBar($total);
        $this->newLine(1);
        $parser = app(GeojsonParser::class);

        $chunks = array_chunk($features, 500);

        foreach ($chunks as $chunk) {
            DB::beginTransaction();

            foreach ($chunk as $feature) {
                $this->importFeature($election, $feature, $parser);
                $bar->advance();
            }

            DB::commit();
        }

        $bar->finish();
        $this->newLine();

        $finalCount = District::where('election_id', $election->id)->count();
        $this->info("Total districts in database: {$finalCount}");
    }

    /**
     * Import a single feature
     */
    private function importFeature(Election $election, array $feature, GeojsonParser $parser): void
    {
        $props = $feature['properties'] ?? [];
        $geometryData = $feature['geometry'] ?? null;

        if (!$geometryData) {
            return;
        }

        $geometry = $parser->parse(json_encode($geometryData));

        // Normalize codes (treat whitespace as empty)
        $municipalityCode = trim((string) ($props['kod_obec'] ?? ''));
        $municipalityName = trim((string) ($props['naz_obec'] ?? ''));

        $cityDistrictCodeRaw = trim((string) ($props['kod_mco'] ?? ''));
        $cityDistrictCode = $cityDistrictCodeRaw !== '' ? $cityDistrictCodeRaw : null;

        $cityDistrictNameRaw = trim((string) ($props['naz_mco'] ?? ''));
        $cityDistrictName = $cityDistrictNameRaw !== '' ? $cityDistrictNameRaw : null;

        // Pairing municipality code: prefer MCO when present (statutory cities)
        $pairingMunicipalityCode = $cityDistrictCode ?? $municipalityCode;
        $pairingMunicipalityCode = trim((string) $pairingMunicipalityCode);
        if ($pairingMunicipalityCode === '') {
            $pairingMunicipalityCode = null;
        }

        // District number used by results CSV (OKRSEK)
        $districtNumberRaw = trim((string) ($props['cislo'] ?? ''));
        $districtNumber = $districtNumberRaw !== '' ? ltrim($districtNumberRaw, '0') : null;
        if ($districtNumber === '') {
            $districtNumber = '0';
        }

        // Only build identifier when both parts are valid
        $identifier = ($pairingMunicipalityCode !== null && $districtNumber !== null)
            ? "{$pairingMunicipalityCode}-{$districtNumber}"
            : null;

        District::create([
            'election_id' => $election->id,

            'municipality_code' => $municipalityCode,
            'municipality_name' => $municipalityName,

            'city_district_code' => $cityDistrictCode,
            'city_district_name' => $cityDistrictName,

            'district_code' => (string) ($props['kod'] ?? $props['objectid'] ?? uniqid()),

            'district_number' => $districtNumber,
            'identifier' => $identifier,

            'region_code' => '',
            'region_name' => '',
            'county_code' => '',
            'county_name' => '',

            'geometry' => $geometry,
        ]);
    }
}
