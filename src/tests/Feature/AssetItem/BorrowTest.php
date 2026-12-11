<?php

namespace Tests\Feature\AssetItem;

use App\Models\LoanHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\AssetItem;
use App\Models\User;
use Tests\Feature\BorrowAssetTest;
use Tests\TestCase;
use Database\Seeders\Testing\BorrowTestSeeder;
use function PHPUnit\Framework\assertEquals;
use function PHPUnit\Framework\assertFalse;
use function PHPUnit\Framework\assertTrue;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class BorrowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $testTime=Carbon::parse(BorrowTestSeeder::BASE_DATETIME,config('app.timezone'));
        $this->travelTo($testTime);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    use RefreshDatabase;
    public function test_example(): void
    {
        // 貸出テストを始めるための初期状態がDBにできることを確認する
        $this->seed(BorrowTestSeeder::class);

        // 個体を取得する
        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-SHORT')
            ->firstOrFail();

        // 取得したデータが期待通りか確認
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);
        $this->assertEquals(101, $item->asset_id);

    }

    public function test_正常な貸出(): void
    {
        $this->seed(BorrowTestSeeder::class);

        //個体を取得する
        $user = User::where('user_name', 'U-NORMAL')
            ->firstOrFail();
        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-SHORT')
            ->firstOrFail();

        // 貸出前の件数を数える
        $unreturnedLoans = LoanHistory::where('user_id', $user->user_id)
            ->where('asset_item_id', $item->asset_item_id)
            ->whereNull('return_date');
        $before = $unreturnedLoans->count();

        $hasActiveLoan = LoanHistory::where('user_id', $user->user_id)
            ->whereDate('due_date', '>=', '2026-12-08')
            ->whereNull('return_date')
            ->exists();

        $this->assertTrue($hasActiveLoan);

        // 貸し出しを行う
        LoanHistory::borrow($user, $item->asset_item_id);

        //貸出後の状態を確かめる、貸出履歴が1件増えたことを確認
        $item->refresh();
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);

        $after = $unreturnedLoans->count();
        $this->assertSame($before + 1, $after);
        $this->assertDatabaseHas('loan_histories', [
            'user_id' => $user->user_id,
            'asset_item_id' => $item->asset_item_id,
            'loan_date' => '2026-12-08 10:00:00',
            'due_date' => '2026-12-11',
            'return_date' => null,
        ]);
    }

    public function test_貸出不可の個体(): void
    {
        $this->seed(BorrowTestSeeder::class);

        $user = User::where('user_name', 'U-NORMAL')
            ->firstOrFail();

        $unavailableItems = [
            'TEST-LOANED' => AssetItem::STATUS_LOANED,
            'TEST-REPAIRING' => AssetItem::STATUS_REPAIRING,
            'TEST-DISPOSED' => AssetItem::STATUS_DISPOSED,
        ];

        foreach ($unavailableItems as $managementNo => $expectedStatus) {
            $item = AssetItem::where('management_no', $managementNo)
                ->firstOrFail();

            $this->assertSame($expectedStatus, $item->status, $managementNo);
            $before = LoanHistory::count();

            try {
                LoanHistory::borrow($user, $item->asset_item_id);
                $this->fail("貸出が拒否されませんでした。");
            } catch (ValidationException) {

            }

            $after = LoanHistory::count();
            $this->assertSame($before, $after, $managementNo);

            $item->refresh();

            $this->assertSame($expectedStatus, $item->status, $managementNo);
        }
    }


    public function test_7日超過で拒否(): void
    {
        $this->seed(BorrowTestSeeder::class);

        $user = User::where('user_name', 'U-OVERDUE7')
            ->firstOrFail();

        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-SHORT')
            ->firstOrFail();

        //個体が貸出可能であることを確認
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);
        $before = LoanHistory::count();

        try {
            LoanHistory::borrow($user, $item->asset_item_id);
            $this->fail("貸出が拒否されませんでした。");
        } catch (ValidationException) {

        }
        
        $after = LoanHistory::count();
        $this->assertSame($before, $after);

        $item->refresh();
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);

    }

    public function test_6日超過では許可(): void
    {
        $this->seed(BorrowTestSeeder::class);
        $user = User::where('user_name', 'U-OVERDUE6')
            ->firstOrFail();
        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-SHORT')
            ->firstOrFail();

        //貸出件数を取得
        $unreturnedLoans = LoanHistory::where('user_id', $user->user_id)
            ->where('asset_item_id', $item->asset_item_id)
            ->whereNull('return_date');

        $before = $unreturnedLoans->count();

        // 貸し出しを行う
        LoanHistory::borrow($user, $item->asset_item_id);

        //状態、貸出中への保存が成功したことを確認 
        $item->refresh();
        $this->assertsame(AssetItem::STATUS_LOANED, $item->status);

        // 件数を確認
        $after = $unreturnedLoans->count();
        $this->assertsame($before + 1, $after);

        $this->assertDatabaseHas('loan_histories', [
            'user_id' => $user->user_id,
            'asset_item_id' => $item->asset_item_id,
            'loan_date' => '2026-12-08 10:00:00',
            'due_date' => '2026-12-11',
            'return_date' => null,
        ]);

    }

    public function test_返却済み履歴は制限対象外(): void
    {
        
        $overDueDays=config('asset.loan_restriction_overdue_days');
        $cutoffDate=today()->subDays($overDueDays)->toDateString();

        $this->seed(BorrowTestSeeder::class);
        $user = User::where('user_name', 'U-NORMAL')
            ->firstOrFail();
        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-SHORT')
            ->firstOrFail();
    
        // 期限が7日以上前の返却済み履歴があることを確認
        $hasReturnedLoan = LoanHistory::where('user_id', $user->user_id)
            ->whereDate('due_date', '<=', $cutoffDate)
            ->whereNotNull('return_date')
            ->exists();

        $this->assertTrue($hasReturnedLoan);

        // 件数が一件増えるか確認
        $unreturnedLoans = LoanHistory::where('user_id', $user->user_id)
            ->where('asset_item_id', $item->asset_item_id)
            ->whereNull('return_date');

        $before = $unreturnedLoans->count();

        // 貸し出しを行う
        LoanHistory::borrow($user, $item->asset_item_id);

        // DBに期待値が入ること、loanedになること確認
        $item->refresh();
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);

        $after = $unreturnedLoans->count();
        $this->assertSame($before + 1, $after);

        $this->assertDatabaseHas('loan_histories', [
            'user_id' => $user->user_id,
            'asset_item_id' => $item->asset_item_id,
            'loan_date' => '2026-12-08 10:00:00',
            'due_date' => '2026-12-11',
            'return_date' => null,
        ]);
    }

    public function test_個体IDと資産マスタIDが異なる(): void
    {
        $this->seed(BorrowTestSeeder::class);
        $user = User::where('user_name', 'U-NORMAL')
            ->firstOrFail();
        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-LONG')
            ->firstOrFail();

        //個体IDと資産マスタIDが異なることを確認
        $this->assertNotEquals($item->asset_id, $item->asset_item_id);

        // 貸し出しを行う
        LoanHistory::borrow($user, $item->asset_item_id);

        // dbに期待値が入ることを確認
        $item->refresh();
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);

        $this->assertDatabaseHas('loan_histories', [
            'user_id' => $user->user_id,
            'asset_item_id' => $item->asset_item_id,
            'loan_date' => '2026-12-08 10:00:00',
            'due_date' => '2026-12-22',
            'return_date' => null,
        ]);

    }

    public function test_存在しない個体(): void
    {
        $this->seed(BorrowTestSeeder::class);

        $user = User::where('user_name', 'U-NORMAL')
            ->firstOrFail();

        $missingItemId = 9999;

        // データベースに情報がないか確認
        $this->assertDatabaseMissing('asset_items', [
            'asset_item_id' => $missingItemId,
        ]);
        $before = LoanHistory::count();

        try {
            LoanHistory::borrow($user, $missingItemId);
            $this->fail("貸出が拒否されませんでした。");
        } catch (ValidationException) {

        }
        $after = LoanHistory::count();
        $this->assertSame($before, $after);


    }
}
