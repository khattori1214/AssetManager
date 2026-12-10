<?php

namespace Tests\Unit\AssetItem;

use Database\Seeders\Testing\BorrowTestSeeder;
// use PHPUnit\Framework\TestCase;
use App\Models\Asset;
use App\Models\AssetItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class LoanHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test2()
    {
        $this->seed(BorrowTestSeeder::class);

        $assetId = 102;

        $assetOrigin = Asset::findLoan($assetId);

        $this->assertEquals(102, $assetOrigin->asset_id);
        $this->assertEquals(14, $assetOrigin->max_loan_days);

    }
}
