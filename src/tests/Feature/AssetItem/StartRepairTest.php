<?php

namespace Tests\Feature\AssetItem;

use Database\Seeders\Testing\AssetItemRepairTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\AssetItem;
use Illuminate\Validation\ValidationException;


class StartRepairTest extends TestCase
{
    use RefreshDatabase;
    public function test_個体の状態がavailableからrepairingになることを確認(): void
    {
        $this->seed(AssetItemRepairTestSeeder::class);
        //個体の状態を管理番号で取得
        $item = AssetItem::where('management_no', 'TEST-AVAILABLE-SHORT')
            ->firstOrFail();

        //個体の状況を確認
        $this->assertSame('available', $item->status);

        //修理を開始する
        $item->startRepair();

        $item->refresh();
        //個体の状況が変化したことを確認
        $this->assertSame('repairing', $item->status);
    }

    public function test_個体の状態がloanedからrepairingへの変更が拒否されることを確認(): void
    {
        $this->seed(AssetItemRepairTestSeeder::class);
        //個体の状態を管理番号で取得
        $item = AssetItem::where('management_no', 'TEST-LOANED')
            ->firstOrFail();

        //個体の状況を確認
        $this->assertSame('loaned', $item->status);

        //修理を開始する
        try {
            $item->startRepair();
            $this->fail('修理開始が拒否されませんでした。');
        } catch (ValidationException $exception) {
            $this->assertSame([
                'status' => ['現在の状態から変更できません。'],
            ], $exception->errors());
        }

        $item->refresh();
        //個体の状況が変化しないことを確認
        $this->assertSame('loaned', $item->status);
    }

    public function test_個体の状態がrepairingからrepairingへの変更が拒否されることを確認(): void
    {
        $this->seed(AssetItemRepairTestSeeder::class);
        //個体の状態を管理番号で取得
        $item = AssetItem::where('management_no', 'TEST-REPAIRING')
            ->firstOrFail();

        //個体の状況を確認
        $this->assertSame('repairing', $item->status);

        //修理を開始する
        try {
            $item->startRepair();
            $this->fail('修理開始が拒否されませんでした。');
        } catch (ValidationException $exception) {
            $this->assertSame([
                'status' => ['現在の状態から変更できません。'],
            ], $exception->errors());
        }

        $item->refresh();
        //個体の状況が変化しないことを確認
        $this->assertSame('repairing', $item->status);
    }

    public function test_個体の状態がdisposedからrepairingが拒否されることを確認(): void
    {
        $this->seed(AssetItemRepairTestSeeder::class);
        //個体の状態を管理番号で取得
        $item = AssetItem::where('management_no', 'TEST-DISPOSED')
            ->firstOrFail();

        //個体の状況を確認
        $this->assertSame('disposed', $item->status);

        //修理を開始する
        try {
            $item->startRepair();
            $this->fail('修理開始が拒否されませんでした。');
        } catch (ValidationException $exception) {
            $this->assertSame([
                'status' => ['現在の状態から変更できません。'],
            ], $exception->errors());
        }

        $item->refresh();
        //個体の状況が変化しないことを確認
        $this->assertSame('disposed', $item->status);
    }
}
