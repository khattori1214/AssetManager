<?php

namespace Tests\Unit\AssetItem;
use App\Models\AssetItem;
use PHPUnit\Framework\TestCase;

class AvailabilityTest extends TestCase
{
    public function test_貸出可能な個体はtrueを返す(): void
    {
        // 1. 準備：新しい AssetItem を作り、状態を available にする。
        // 2. 実行：その個体の isAvailable() を呼び、戻り値を受け取る。
        // 3. 検証：戻り値が true で、呼び出したあとも個体の状態が available のままだと確かめる。
        // 準備
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_AVAILABLE;

        // 実行
        $actual = $item->isAvailable();

        // 検証
        $this->assertTrue($actual);
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);
    }

    public function test_貸出中の個体はfalseを返す(): void
    {
        // 1. 準備：新しい AssetItem を作り、状態を loaned にする。
        // 2. 実行：その個体の isAvailable() を呼び、戻り値を受け取る。
        // 3. 検証：戻り値が false で、呼び出したあとも個体の状態が loaned のままだと確かめる。
        // 準備
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_LOANED;

        // 実行
        $actual = $item->isAvailable();

        // 検証
        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);
    }

    public function test_修理中の個体はfalseを返す(): void
    {
        // 1. 準備：新しい AssetItem を作り、状態を repairing にする。
        // 2. 実行：その個体の isAvailable() を呼び、戻り値を受け取る。
        // 3. 検証：戻り値が false で、呼び出したあとも個体の状態が repairing のままだと確かめる。
        // 準備
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_REPAIRING;

        // 実行
        $actual = $item->isAvailable();

        // 検証
        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_REPAIRING, $item->status);
    }

    public function test_廃棄済みの個体はfalseを返す(): void
    {
        // 1. 準備：新しい AssetItem を作り、状態を disposed にする。
        // 2. 実行：その個体の isAvailable() を呼び、戻り値を受け取る。
        // 3. 検証：戻り値が false で、呼び出したあとも個体の状態が disposed のままだと確かめる。
        // 準備
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_DISPOSED;

        // 実行
        $actual = $item->isAvailable();

        // 検証
        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_DISPOSED, $item->status);
    }

}
