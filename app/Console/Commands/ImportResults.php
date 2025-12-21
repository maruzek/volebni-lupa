<?php

namespace App\Console\Commands;

use App\Models\District;
use App\Models\DistrictResult;
use App\Models\Election;
use App\Models\ElectionParty;
use App\Models\PartyResult;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use League\Csv\Reader;

class ImportResults extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:results 
                            {election : Election slug, e.g., parlamentni-2025}
                            {--debug : Show sample data and exit}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import election results from local CSV files';

    // File names per election type (T4 = totals, T4p = party votes)
    private array $fileNames = [
        'ps2025' => ['totals' => 'pst4.csv', 'parties' => 'pst4p.csv'],
        'kz2024' => ['totals' => 'kzt4.csv', 'parties' => 'kzt4p.csv'],
        'ep2024' => ['totals' => 'ept4.csv', 'parties' => 'ept4p.csv'],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $slug = $this->argument('election');
        $election = Election::where('slug', $slug)->first();

        if (!$election) {
            $this->error("Election '{$slug}' not found.");
            return Command::FAILURE;
        }

        // Check prerequisites
        $districtCount = District::where('election_id', $election->id)->count();
        if ($districtCount === 0) {
            $this->error('No districts found. Run import:geojson first.');
            return Command::FAILURE;
        }

        $partyCount = ElectionParty::where('election_id', $election->id)->count();
        if ($partyCount === 0) {
            $this->error('No parties found. Run import:parties first.');
            return Command::FAILURE;
        }

        $this->info("Importing results for: {$election->name}");
        $this->info("Districts: {$districtCount}, Parties: {$partyCount}");

        try {
            $files = $this->fileNames[$election->data_prefix] ?? null;
            if (!$files) {
                $this->error("No file configuration for {$election->data_prefix}");
                return Command::FAILURE;
            }

            $t4Data = $this->loadLocalCsv($election, $files['totals']);
            $t4pData = $this->loadLocalCsv($election, $files['parties']);

            if (!$t4Data || !$t4pData) {
                return Command::FAILURE;
            }

            if ($this->option('debug')) {
                $this->debugData($election, $t4Data, $t4pData);
                return Command::SUCCESS;
            }

            // Build lookups
            $this->info('Building lookups...');
            $districts = $this->buildDistrictLookup($election);
            $electionParties = ElectionParty::where('election_id', $election->id)
                ->get()
                ->keyBy('election_number');

            $this->info("Loaded {$districts->count()} districts, {$electionParties->count()} parties");

            // Clear existing results
            $this->clearExistingResults($election);

            // Import district totals
            $this->importDistrictTotals($election, $t4Data, $districts);

            // Import party results
            $this->importPartyResults($election, $t4pData, $districts, $electionParties);

            $this->newLine();
            $this->info('✓ Results imported successfully.');

            // Summary
            $totalResults = DistrictResult::whereHas('district', fn($q) => $q->where('election_id', $election->id))->count();
            $totalPartyResults = PartyResult::whereHas('district', fn($q) => $q->where('election_id', $election->id))->count();
            $this->info("District results: {$totalResults}");
            $this->info("Party results: {$totalPartyResults}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Import failed: {$e->getMessage()}");
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Load CSV from local storage (storage/app/elections/...)
     */
    private function loadLocalCsv(Election $election, string $filename): ?\Illuminate\Support\Collection
    {
        $path = storage_path("app/private/elections/{$election->data_prefix}/{$filename}");

        if (!file_exists($path)) {
            $this->error("File not found: {$path}");
            $this->info("Place the file here: storage/app/private/elections/{$election->data_prefix}/{$filename}");
            return null;
        }

        $this->line("Loading: {$path}");
        $content = file_get_contents($path);

        $csv = Reader::createFromString($content);
        $csv->setHeaderOffset(0);

        $records = collect($csv->getRecords());
        $this->line("  Loaded {$records->count()} records");

        return $records;
    }

    /**
     * Build district lookup keyed by identifier (trimmed)
     */
    private function buildDistrictLookup(Election $election): \Illuminate\Support\Collection
    {
        return District::where('election_id', $election->id)
            ->whereNotNull('identifier')
            ->get()
            ->mapWithKeys(function (District $d) {
                $key = trim((string) $d->identifier);
                return $key !== '' ? [$key => $d] : [];
            });
    }

    /**
     * Identifier used to pair GeoJSON <-> CSV.
     * Must match ImportGeoJson.php: "{pairingMunicipalityCode}-{districtNumber}"
     *
     * For ps2025 PST4/PST4P, pairingMunicipalityCode is in column OBEC,
     * and districtNumber is OKRSEK.
     */
    private function buildIdentifierFromRow(array $row): ?string
    {
        $obec = isset($row['OBEC']) ? trim((string) $row['OBEC']) : '';
        $okrsek = isset($row['OKRSEK']) ? trim((string) $row['OKRSEK']) : '';

        if ($obec === '' || $okrsek === '') {
            return null;
        }

        // Normalize OKRSEK like in GeoJSON import (strip leading zeros)
        $okrsek = ltrim($okrsek, '0');
        if ($okrsek === '') {
            $okrsek = '0';
        }

        return "{$obec}-{$okrsek}";
    }

    /**
     * Clear existing results for this election
     */
    private function clearExistingResults(Election $election): void
    {
        $districtIds = District::where('election_id', $election->id)->pluck('id');

        $deletedPartyResults = PartyResult::whereIn('district_id', $districtIds)->delete();
        $deletedDistrictResults = DistrictResult::whereIn('district_id', $districtIds)->delete();

        if ($deletedPartyResults > 0 || $deletedDistrictResults > 0) {
            $this->warn("Cleared existing results: {$deletedDistrictResults} district results, {$deletedPartyResults} party results");
        }
    }

    /**
     * Debug: show sample data structure
     */
    private function debugData(Election $election, \Illuminate\Support\Collection $t4Data, \Illuminate\Support\Collection $t4pData): void
    {
        $this->info('=== T4 (District Totals) Sample (first row) ===');
        $sample = $t4Data->first();
        if ($sample) {
            foreach ($sample as $key => $value) {
                $this->line("  {$key}: {$value}");
            }
        }

        $this->newLine();
        $this->info('=== T4p (Party Votes) Sample (first row) ===');
        $sampleP = $t4pData->first();
        if ($sampleP) {
            foreach ($sampleP as $key => $value) {
                $this->line("  {$key}: {$value}");
            }
        }

        $this->newLine();
        $this->info('=== Identifier Building (CSV first row) ===');
        if ($sample) {
            $this->line('  Identifier: ' . ($this->buildIdentifierFromRow($sample) ?? '(null)'));
        }

        $this->newLine();
        $this->info('=== DB Identifier Sample ===');
        $districts = District::where('election_id', $election->id)
            ->limit(5)
            ->get(['district_code', 'identifier', 'municipality_code', 'city_district_code', 'district_number']);

        foreach ($districts as $district) {
            $this->line("  identifier: {$district->identifier} | district_code: {$district->district_code} | obec: {$district->municipality_code} | mco: {$district->city_district_code} | cislo: {$district->district_number}");
        }

        $this->newLine();
        $this->info('=== Match Test (find first CSV row that matches DB.identifier) ===');

        $lookup = $this->buildDistrictLookup($election);

        $found = null;
        foreach ($t4Data->take(5000) as $row) {
            $id = $this->buildIdentifierFromRow($row);
            if ($id !== null && $lookup->has($id)) {
                $found = ['identifier' => $id, 'row' => $row, 'district' => $lookup->get($id)];
                break;
            }
        }

        if (!$found) {
            $this->warn('No matching row found in first 5000 T4 records.');
            $this->line('This can still be OK if early rows are special/non-geo okrsky; try increasing the sample size or run a full import to see matched/unmatched counts.');
            return;
        }

        $this->info("Found match: {$found['identifier']}");
        $d = $found['district'];

        $this->line("DB district id={$d->id}, identifier={$d->identifier}, district_code={$d->district_code}, obec={$d->municipality_code} ({$d->municipality_name}), mco={$d->city_district_code} ({$d->city_district_name}), cislo={$d->district_number}");

        $this->newLine();
        $this->info('CSV row (matching):');
        foreach ($found['row'] as $k => $v) {
            $this->line("  {$k}: {$v}");
        }

        $this->newLine();
        $this->info('=== Quick match ratio (first 5000 T4 rows) ===');
        $matched = 0;
        $total = 0;

        foreach ($t4Data->take(5000) as $row) {
            $total++;
            $id = $this->buildIdentifierFromRow($row);
            if ($id !== null && $lookup->has($id)) {
                $matched++;
            }
        }

        $this->line("Matched {$matched} / {$total} (in first 5000 rows)");
    }

    /**
     * Import district totals from T4
     */
    private function importDistrictTotals(
        Election $election,
        \Illuminate\Support\Collection $t4Data,
        \Illuminate\Support\Collection $districts
    ): void {
        $this->info('Importing district totals...');

        $bar = $this->output->createProgressBar($t4Data->count());
        $matched = 0;
        $unmatched = 0;
        $unmatchedSamples = [];

        $chunks = $t4Data->chunk(500);

        foreach ($chunks as $chunk) {
            DB::beginTransaction();

            foreach ($chunk as $row) {
                $identifier = $this->buildIdentifierFromRow($row);

                if ($identifier === null) {
                    $unmatched++;
                    if (count($unmatchedSamples) < 5) {
                        $unmatchedSamples[] = '(null identifier)';
                    }
                    $bar->advance();
                    continue;
                }

                $district = $districts->get($identifier);

                if (!$district) {
                    $unmatched++;
                    if (count($unmatchedSamples) < 5) {
                        $unmatchedSamples[] = $identifier;
                    }
                    $bar->advance();
                    continue;
                }

                // Update district with county info from CSV (no region in T4)
                $district->update([
                    'county_code' => isset($row['OKRES']) ? trim((string) $row['OKRES']) : '',
                ]);

                DistrictResult::updateOrCreate(
                    ['district_id' => $district->id],
                    [
                        'registered_voters' => (int) ($row['VOL_SEZNAM'] ?? 0),
                        'envelopes_issued' => (int) ($row['VYD_OBALKY'] ?? 0),
                        'envelopes_returned' => (int) ($row['ODEVZ_OBAL'] ?? 0),
                        'valid_votes' => (int) ($row['PL_HL_CELK'] ?? 0),
                    ]
                );

                $matched++;
                $bar->advance();
            }

            DB::commit();
        }

        $bar->finish();
        $this->newLine();
        $this->info("  Matched: {$matched}, Unmatched: {$unmatched}");

        if (!empty($unmatchedSamples)) {
            $this->warn("  Sample unmatched identifiers: " . implode(', ', $unmatchedSamples));
        }
    }

    /**
     * Import party results from T4p
     */
    private function importPartyResults(
        Election $election,
        \Illuminate\Support\Collection $t4pData,
        \Illuminate\Support\Collection $districts,
        \Illuminate\Support\Collection $electionParties
    ): void {
        $this->info('Importing party results...');

        $bar = $this->output->createProgressBar($t4pData->count());
        $imported = 0;
        $skipped = 0;

        $chunks = $t4pData->chunk(1000);

        foreach ($chunks as $chunk) {
            DB::beginTransaction();

            foreach ($chunk as $row) {
                $identifier = $this->buildIdentifierFromRow($row);

                if ($identifier === null) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                // IMPORTANT: lookup by identifier, not by district_code
                $district = $districts->get($identifier);

                if (!$district) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                $electionNumber = (int) ($row['KSTRANA'] ?? 0);
                $electionParty = $electionParties->get($electionNumber);

                if (!$electionParty) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                PartyResult::updateOrCreate(
                    [
                        'district_id' => $district->id,
                        'election_party_id' => $electionParty->id,
                    ],
                    [
                        'votes' => (int) ($row['POC_HLASU'] ?? 0),
                    ]
                );

                $imported++;
                $bar->advance();
            }

            DB::commit();
        }

        $bar->finish();
        $this->newLine();
        $this->info("  Imported: {$imported}, Skipped: {$skipped}");
    }
}
