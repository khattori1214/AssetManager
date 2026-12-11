<?php

namespace Database\Seeders\Testing;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\LoanCategory;
use App\Models\Asset;
use App\Models\AssetItem;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use RuntimeException;
class AssetItemRepairTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //テスト用の個体を用意する
        
        // 外部キーを設定する
        // testing環境であること、DBの接続先を確認する

        if (!App::environment('testing')) {
            throw new RuntimeException('テスト環境ではありません。');
        }

        $dbName = DB::connection()->getDatabaseName();

        if (($dbName !== 'AssetManager_test')) {
            throw new RuntimeException('テスト用DBではありません。');
        }
        
          // 貸出カテゴリ
        LoanCategory::insert([
            [
                'category_id' => 1,
                'category_name' => 'A-SHORT',
                'max_loan_days' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 資産マスタ
        Asset::create([
            'asset_id' => '101',
            'asset_name' => 'A_SHORT',
            'category_id' => 1,
            'asset_type' => 'loan',
            'stock' => null,
            'min_stock' => null,
            'unit' => '台',
            'max_request_quantity' => null,
            'monthly_request_limit' => null,
        ]);

         // 個体4件を登録
        AssetItem::create([
            'asset_item_id' => 1001,
            'asset_id' => 101,
            'management_no' => 'TEST-AVAILABLE-SHORT',
            'status' => 'available',
        ]);

         AssetItem::create([
            'asset_item_id' => 1002,
            'asset_id' => 101,
            'management_no' => 'TEST-REPAIRING',
            'status' => 'repairing',
        ]);

        AssetItem::create([
            'asset_item_id' => 1003,
            'asset_id' => 101,
            'management_no' => 'TEST-DISPOSED',
            'status' => 'disposed',
            'disposed_on' => '2026-12-08'
        ]);

        AssetItem::create([
            'asset_item_id' => 1004,
            'asset_id' => 101,
            'management_no' => 'TEST-LOANED',
            'status' => 'loaned',
        ]);
    }
}
