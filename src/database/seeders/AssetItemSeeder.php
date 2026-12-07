<?php

namespace Database\Seeders;

use App\Models\AssetItem;
use Illuminate\Database\Seeder;

class AssetItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        AssetItem::create([
            'asset_id' => 1,
            'management_no' => 'PC-001',
            'serial_no' => 'SN-001',
            'status' => 'available',
            'acquired_on' => '2026-12-01',
            'note' => null,
        ]);

          AssetItem::create([
            'asset_id' => 2,
            'management_no' => 'PC-002',
            'serial_no' => 'SN-002',
            'status' => 'loaned',
            'acquired_on' => '2026-11-01',
            'note' => null,
        ]);
    }
}
