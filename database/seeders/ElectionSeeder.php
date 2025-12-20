<?php

namespace Database\Seeders;

use App\Models\Election;
use Illuminate\Database\Seeder;

class ElectionSeeder extends Seeder
{
    public function run(): void
    {
        $elections = [
            [
                'type' => 'municipal',
                'year' => 2022,
                'date' => '2022-09-23',
                'name' => 'Komunální volby 2022',
                'slug' => 'komunalni-2022',
                'data_prefix' => 'kv2022',
            ],
            [
                'type' => 'presidential',
                'year' => 2023,
                'date' => '2023-01-13',
                'name' => 'Prezidentské volby 2023',
                'slug' => 'prezidentske-2023',
                'data_prefix' => 'prez2023',
            ],
            [
                'type' => 'european',
                'year' => 2024,
                'date' => '2024-06-07',
                'name' => 'Volby do Evropského parlamentu 2024',
                'slug' => 'evropske-2024',
                'data_prefix' => 'ep2024',
            ],
            [
                'type' => 'regional',
                'year' => 2024,
                'date' => '2024-09-20',
                'name' => 'Krajské volby 2024',
                'slug' => 'krajske-2024',
                'data_prefix' => 'kz2024',
            ],
            [
                'type' => 'parliamentary',
                'year' => 2025,
                'date' => '2025-09-20',
                'name' => 'Parlamentní volby 2025',
                'slug' => 'parlamentni-2025',
                'data_prefix' => 'ps2025',
            ],
        ];

        foreach ($elections as $election) {
            Election::updateOrCreate(
                ['slug' => $election['slug']],
                $election
            );
        }

        $this->command->info('Created ' . count($elections) . ' elections.');
    }
}
