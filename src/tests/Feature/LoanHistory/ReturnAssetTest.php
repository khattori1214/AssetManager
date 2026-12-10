<?php

namespace Tests\Feature\LoanHistory;

use App\Models\AssetItem;
use App\Models\LoanHistory;
use App\Models\User;
use Database\Seeders\Testing\BorrowTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnAssetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(
            Carbon::parse(
                BorrowTestSeeder::BASE_DATETIME,
                config('app.timezone')
            )
        );

        $this->seed(BorrowTestSeeder::class);
    }

    protected function tearDown(): void
    {
        try {
            $this->travelBack();
        } finally {
            parent::tearDown();
        }
    }

    public function test_本人の未返却履歴を返却できる(): void
    {
        // 準備
        $user = User::where('user_name', 'U-NORMAL')->firstOrFail();

        $item = AssetItem::where('management_no', 'TEST-LOANED')
            ->firstOrFail();

        $history = LoanHistory::where('user_id', $user->user_id)
            ->where('asset_item_id', $item->asset_item_id)
            ->whereNull('return_date')
            ->firstOrFail();

        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);

        $beforeCount = LoanHistory::count();

        // 実行
        // $returned = LoanHistory::returnAsset(
        //     $user,
        //     $history->loan_history_id,
        // );

        $returned = $history->returnAsset($user);

        // DBから取得し直して検証
        $history->refresh();
        $item->refresh();

        $this->assertSame(
            $history->loan_history_id,
            $returned->loan_history_id
        );

        $this->assertDatabaseHas('loan_histories', [
            'loan_history_id' => $history->loan_history_id,
            'user_id' => $user->user_id,
            'asset_item_id' => $item->asset_item_id,
            'return_date' => '2026-12-08 10:00:00',
        ]);

        $this->assertSame(
            AssetItem::STATUS_AVAILABLE,
            $item->status
        );

        // 返却は既存履歴の更新なので、件数は増減しない
        $this->assertSame($beforeCount, LoanHistory::count());
    }

    public function test_他人の貸出履歴は返却できない(): void
    {
        $user = User::where('user_name', 'U-NORMAL')->firstOrFail();

        $otherUser = User::where('user_name', 'U-OVERDUE7')->firstOrFail();

        $item = AssetItem::where('management_no', 'TEST-LOANED')
            ->firstOrFail();

        $history = LoanHistory::where('user_id', $user->user_id)
            ->where('asset_item_id', $item->asset_item_id)
            ->whereNull('return_date')
            ->firstOrFail();

        $before = $this->databaseState();

        $this->assertReturnRejected($otherUser, $history);

        $this->assertSame($before, $this->databaseState());
    }


    public function test_返却済み履歴への要求で再貸出中の個体を返却しない(): void
    {
        //　返却済み履歴を作成する
        $user = User::where('user_name', 'U-NORMAL')->firstOrFail();
        
        $otherUser = User::where('user_name', 'U-OVERDUE6')->firstOrFail();

        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-LONG')
            ->firstOrFail();

        $returnedHistory = LoanHistory::where('user_id', $user->user_id)
            ->where('asset_item_id', $item->asset_item_id)
            ->whereDate('due_date', '<=', '2026-12-01')
            ->whereNotNull('return_date')
            ->firstOrFail();


        // 同じ個体を再貸し出しする
        LoanHistory::borrow($otherUser, $item->asset_item_id);

        // 再貸し出し後の履歴と個体のデータを確認
        $before = $this->databaseState();

        // 再貸出中の個体を返却する
        $this->assertReturnRejected($user, $returnedHistory);

        // 拒否後のDBを確認する
        $this->assertSame($before, $this->databaseState());
    }


    /**
     * 期待する理由で返却が拒否されたことを確認する。
     * catch後に呼び出し元へ戻るので、その後のDB検証も実行できる。
     */
    private function assertReturnRejected(
        User $user,
        LoanHistory $history
    ): void {
        try {
            $history->returnAsset($user);
        } catch (ValidationException $exception) {
            $this->assertSame([
                'error' => ['返却履歴が見つかりません。'],
            ], $exception->errors());

            return;
        }

        $this->fail('返却が拒否されませんでした。');
    }

    /**
     * 拒否前後で比較するため、DBの値を配列として取得する。
     */
    private function databaseState(): array
    {
        return [
            'loan_histories' => DB::table('loan_histories')
                ->orderBy('loan_history_id')
                ->get()
                ->map(fn($row) => (array) $row)
                ->all(),

            'asset_items' => DB::table('asset_items')
                ->orderBy('asset_item_id')
                ->get()
                ->map(fn($row) => (array) $row)
                ->all(),
        ];
    }
}
