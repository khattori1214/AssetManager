<?php

namespace Database\Seeders\Testing;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\LoanCategory;
use App\Models\Asset;
use App\Models\Role;
use App\Models\AssetItem;
use App\Models\LoanHistory;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Carbon\Carbon;


class BorrowTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    public const BASE_DATETIME = ('2026-12-08 10:00:00');
    public function run(): void
    {
        // 外部キーを設定する
        // testing環境であること、DBの接続先を確認する

        if (!App::environment('testing')) {
            throw new RuntimeException('テスト環境ではありません。');
        }

        $dbName = DB::connection()->getDatabaseName();

        if (($dbName !== 'AssetManager_test')) {
            throw new RuntimeException('テスト用DBではありません。');
        }

        $datetime = new Carbon(self::BASE_DATETIME, config('app.timezone'));

        $overDueDays=config('asset.loan_restriction_overdue_days');
        // $cutoffDate=today()->subDays($overDueDays)->toDateString();
        
        // 権限マスタ
        Role::create([
            'role_id' => 1,
            'role_name' => '管理者',
        ]);

        Role::create([
            'role_id' => 2,
            'role_name' => '一般社員',
        ]);

        // 社員マスタ
        User::create([
            'user_id' => 1,
            'employee_no' => '1',
            'user_name' => 'U-NORMAL',
            'email' => 'aaa@example.com',
            'password' => 'abc12345!',
            'role_id' => 2,
        ]);

        User::create([
            'user_id' => 2,
            'employee_no' => '2',
            'user_name' => 'U-OVERDUE7',
            'email' => 'bbb@example.com',
            'password' => 'abc12345!',
            'role_id' => 2,
        ]);

        User::create([
            'user_id' => 3,
            'employee_no' => '3',
            'user_name' => 'U-OVERDUE6',
            'email' => 'ccc@example.com',
            'password' => 'abc12345!',
            'role_id' => 2,
        ]);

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

        LoanCategory::insert([
            [
                'category_id' => 2,
                'category_name' => 'A-LONG',
                'max_loan_days' => 14,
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

        Asset::create([
            'asset_id' => '102',
            'asset_name' => 'A_LONG',
            'category_id' => 2,
            'asset_type' => 'loan',
            'stock' => null,
            'min_stock' => null,
            'unit' => '台',
            'max_request_quantity' => null,
            'monthly_request_limit' => null,
        ]);

        // 個体7件を登録
        AssetItem::create([
            'asset_item_id' => 1001,
            'asset_id' => 101,
            'management_no' => 'TEST-AVAILABLE-SHORT',
            'status' => 'available',
        ]);

        AssetItem::create([
            'asset_item_id' => 1002,
            'asset_id' => 102,
            'management_no' => 'TEST-AVAILABLE-LONG',
            'status' => 'available',
        ]);

        AssetItem::create([
            'asset_item_id' => 1003,
            'asset_id' => 101,
            'management_no' => 'TEST-REPAIRING',
            'status' => 'repairing',
        ]);

        AssetItem::create([
            'asset_item_id' => 1004,
            'asset_id' => 101,
            'management_no' => 'TEST-DISPOSED',
            'status' => 'disposed',
            'disposed_on' => '2026-12-08'
        ]);

        AssetItem::create([
            'asset_item_id' => 1005,
            'asset_id' => 101,
            'management_no' => 'TEST-LOANED',
            'status' => 'loaned',
        ]);

        AssetItem::create([
            'asset_item_id' => 1006,
            'asset_id' => 101,
            'management_no' => 'TEST-OVERDUE7',
            'status' => 'loaned',
        ]);

        AssetItem::create([
            'asset_item_id' => 1007,
            'asset_id' => 101,
            'management_no' => 'TEST-OVERDUE6',
            'status' => 'loaned',
        ]);

        // 貸出履歴の作成
        // 貸出中３個体について対応する社員のみ返却履歴を作成
        LoanHistory::create([
            'user_id' => 1,
            'asset_item_id' => 1005,
            'loan_date' => $datetime->copy()->subDays(10),
            'due_date' => $datetime->copy()->addDay()->toDateString(),
            'return_date' => null,
        ]);

        // 7日超過
        LoanHistory::create([
            'user_id' => 2,
            'asset_item_id' => 1006,
            'loan_date' => $datetime->copy()->subDays(10),
            'due_date' => $datetime->copy()->subDays($overDueDays)->toDateString(),
            'return_date' => null,
        ]);

        // 6日超過
        LoanHistory::create([
            'user_id' => 3,
            'asset_item_id' => 1007,
            'loan_date' => $datetime->copy()->subDays(9),
            'due_date' => $datetime->copy()->subDays($overDueDays-1)->toDateString(),
            'return_date' => null,
        ]);

        // 返却済み貸出履歴
        LoanHistory::create([
            'user_id' => 1,
            'asset_item_id' => 1002,
            'loan_date' => $datetime->copy()->subDays(21),
            'due_date' => $datetime->copy()->subDays($overDueDays)->toDateString(),
            'return_date' => $datetime->copy()->subDays(6),
        ]);
    }
}
