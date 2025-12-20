<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Models\ElectionParty;
use App\Models\Party;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use League\Csv\Reader;

class ImportParties extends Command
{
    protected $signature = 'import:parties {election : Election slug, e.g., parlamentni-2025}';

    protected $description = 'Import political parties from volby.cz for a specific election';

    private string $baseUrl = 'https://www.volby.cz/opendata';

    // URL patterns per election type
    // Format: {baseUrl}/{data_prefix}/csv_od/{file_prefix}rkl.csv
    private array $filePrefixes = [
        'ps2025' => 'ps',      // parliamentary
        'kz2024' => 'kz',      // regional
        'ep2024' => 'ep',      // european
        'prez2023' => 'prez',  // presidential
        'kv2022' => 'kv',      // municipal
    ];

    public function handle(): int
    {
        $slug = $this->argument('election');
        $election = Election::where('slug', $slug)->first();

        if (!$election) {
            $this->error("Election '{$slug}' not found.");
            $this->info('Available elections:');
            Election::all()->each(fn($e) => $this->line("  - {$e->slug}"));
            return Command::FAILURE;
        }

        $this->info("Importing parties for: {$election->name}");

        try {
            DB::beginTransaction();

            // 1. Download and parse main party list (psrkl.csv)
            $parties = $this->downloadPartiesList($election);
            $this->info("Found {$parties->count()} parties/coalitions.");

            // 2. Download coalition composition (psrkl_slozeni.csv)
            $coalitionMembers = $this->downloadCoalitionMembers($election);
            $this->info("Found {$coalitionMembers->count()} coalition member entries.");

            // 3. Create/update global party registry
            $this->createGlobalParties($parties, $coalitionMembers);

            // 4. Create election-specific party entries
            $this->createElectionParties($election, $parties);

            // 5. Link coalition members
            $this->linkCoalitionMembers($election, $coalitionMembers);

            DB::commit();

            $this->info('✓ Parties imported successfully.');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Import failed: {$e->getMessage()}");
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Get file prefix for election (ps, kz, ep, etc.)
     */
    private function getFilePrefix(Election $election): string
    {
        return $this->filePrefixes[$election->data_prefix] 
            ?? substr($election->data_prefix, 0, -4); // fallback: remove year
    }

    /**
     * Download main party list CSV
     */
    private function downloadPartiesList(Election $election): \Illuminate\Support\Collection
    {
        $prefix = $this->getFilePrefix($election);
        $url = "{$this->baseUrl}/{$election->data_prefix}/csv_od/{$prefix}rkl.csv";
        $this->line("Downloading: {$url}");

        /** @var \Illuminate\Http\Client\Response $response */
        $response = Http::get($url);

        if (!$response->successful()) {
            throw new \Exception("Failed to download party list: HTTP {$response->status()}");
        }

        $csv = Reader::createFromString($response->body());
        $csv->setHeaderOffset(0);

        return collect($csv->getRecords())->map(fn($row) => [
            'election_number' => (int) $row['KSTRANA'],
            'registry_number' => (int) $row['VSTRANA'],
            'name' => $this->cleanString($row['NAZEVCELK']),
            'short_name' => $this->cleanString($row['NAZEV_STRK'] ?? $row['NAZEVCELK']),
            'abbreviation' => $this->cleanString($row['ZKRATKAK8'] ?? null),
            'member_count' => (int) ($row['POCSTRVKO'] ?? 1),
        ]);
    }

    /**
     * Download coalition members CSV
     */
    private function downloadCoalitionMembers(Election $election): \Illuminate\Support\Collection
    {
        $prefix = $this->getFilePrefix($election);
        $url = "{$this->baseUrl}/{$election->data_prefix}/csv_od/{$prefix}rkl_slozeni.csv";
        $this->line("Downloading: {$url}");

        /** @var \Illuminate\Http\Client\Response $response */
        $response = Http::get($url);

        if (!$response->successful()) {
            $this->warn("No coalition file found (HTTP {$response->status()}). Skipping.");
            return collect();
        }

        if (empty($response->body())) {
            $this->warn("No coalition file found (empty response). Skipping.");
            return collect();
        }

        $csv = Reader::createFromString($response->body());
        $csv->setHeaderOffset(0);

        return collect($csv->getRecords())->map(fn($row) => [
            'election_number' => (int) $row['KSTRANA'],
            'type' => $row['TYPSLOZENI'],
            'member_registry_number' => (int) $row['NSTRANA'],
        ]);
    }

    /**
     * Create or update global party registry entries
     */
    private function createGlobalParties(
        \Illuminate\Support\Collection $parties,
        \Illuminate\Support\Collection $coalitionMembers
    ): void {
        $this->line('Creating global party registry entries...');

        // Collect all unique registry numbers
        $registryNumbers = $parties->pluck('registry_number')
            ->merge($coalitionMembers->pluck('member_registry_number'))
            ->unique();

        $bar = $this->output->createProgressBar($registryNumbers->count());

        foreach ($registryNumbers as $registryNumber) {
            // Check if party already exists - don't overwrite existing data
            $existingParty = Party::where('registry_number', $registryNumber)->first();
            
            if ($existingParty) {
                // Party already in registry, skip to preserve original name
                $bar->advance();
                continue;
            }

            // Find party info - prefer main party list
            $partyInfo = $parties->firstWhere('registry_number', $registryNumber);

            Party::create([
                'registry_number' => $registryNumber,
                'name' => $partyInfo['name'] ?? "Strana #{$registryNumber}",
                'abbreviation' => $partyInfo['abbreviation'] ?? null,
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    /**
     * Create election-specific party entries
     */
    private function createElectionParties(
        Election $election,
        \Illuminate\Support\Collection $parties
    ): void {
        $this->line('Creating election party entries...');

        $bar = $this->output->createProgressBar($parties->count());

        foreach ($parties as $party) {
            ElectionParty::updateOrCreate(
                [
                    'election_id' => $election->id,
                    'election_number' => $party['election_number'],
                ],
                [
                    'name' => $party['short_name'],
                    'abbreviation' => $party['abbreviation'],
                    'is_coalition' => $party['member_count'] > 1,
                    'member_count' => $party['member_count'],
                ]
            );

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    /**
     * Link coalition members to their election parties
     */
    private function linkCoalitionMembers(
        Election $election,
        \Illuminate\Support\Collection $coalitionMembers
    ): void {
        $this->line('Linking coalition members...');

        // Group by election number (KSTRANA)
        $grouped = $coalitionMembers->groupBy('election_number');

        $bar = $this->output->createProgressBar($grouped->count());

        foreach ($grouped as $electionNumber => $members) {
            $electionParty = ElectionParty::where('election_id', $election->id)
                ->where('election_number', $electionNumber)
                ->first();

            if (!$electionParty) {
                $this->warn("Election party not found for KSTRANA={$electionNumber}");
                continue;
            }

            // Get party IDs for all members
            $partyIds = Party::whereIn(
                'registry_number',
                $members->pluck('member_registry_number')
            )->pluck('id');

            // Sync the relationship (replaces existing)
            $electionParty->memberParties()->sync($partyIds);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    /**
     * Clean string from CSV (remove quotes, trim)
     */
    private function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim($value, " \t\n\r\0\x0B\"");
    }
}
