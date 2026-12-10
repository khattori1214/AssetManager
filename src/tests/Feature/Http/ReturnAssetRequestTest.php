<?php

namespace Tests\Feature\Http;

use App\Models\LoanHistory;
use Database\Seeders\Testing\BorrowTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;


class ReturnAssetRequestTest extends TestCase
{
    use RefreshDatabase;
    public function test_存在しない貸出履歴は返却できない(): void
    {

        $this->seed(BorrowTestSeeder::class);

        $user = User::where('user_name', 'U-NORMAL')
            ->firstOrFail();
        $missingHistoryId = 9999;

        $this->assertDatabaseMissing('loan_histories', [
            'loan_history_id' => $missingHistoryId,
        ]);

        // 実行前のDBを確認する
        $before = $this->databaseState();

        // 認証済みの状態でID送信する
        $this->actingAs($user);
        $this->post('/histories/return', ['loan_history_id' => $missingHistoryId])
            ->assertSessionHasErrors(['error' => '返却できる貸出履歴が見つかりません。']);

            
        $this->assertNull(session('success'));

        // DBデータが変わらないことを確認する
        $this->assertSame($before, $this->databaseState());

    }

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
