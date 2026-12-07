<?php

namespace Tests\Unit;

use App\Models\AssetItem;
use PHPUnit\Framework\TestCase;

class AssetItemTest extends TestCase
{


    public function test_貸出可能から修理中への変更を許可する(): void
    {
        // 準備
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_AVAILABLE;

        // 実行
        $actual = $item->canTransitionTo(AssetItem::STATUS_REPAIRING);

        // 検証
        $this->assertTrue($actual);
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);
    }

    public function test_修理中から貸出可能への変更を許可する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_REPAIRING;

        $actual = $item->canTransitionTo(AssetItem::STATUS_AVAILABLE);

        $this->assertTrue($actual);
        $this->assertSame(AssetItem::STATUS_REPAIRING, $item->status);
    }

    public function test_貸出中から修理中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_LOANED;

        $actual = $item->canTransitionTo(AssetItem::STATUS_REPAIRING);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);
    }

    public function test_廃棄から貸出可能への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_DISPOSED;

        $actual = $item->canTransitionTo(AssetItem::STATUS_AVAILABLE);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_DISPOSED, $item->status);
    }

    public function test_貸出可能から貸出可能への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_AVAILABLE;

        $actual = $item->canTransitionTo(AssetItem::STATUS_AVAILABLE);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);
    }

    public function test_貸出可能から貸出中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_AVAILABLE;

        $actual = $item->canTransitionTo(AssetItem::STATUS_LOANED);
        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);

    }

    public function test_貸出可能から廃棄への変更を許可する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_AVAILABLE;
        $actual = $item->canTransitionTo(AssetItem::STATUS_DISPOSED);

        $this->assertTrue($actual);
        $this->assertSame(AssetItem::STATUS_AVAILABLE, $item->status);
    }

    public function test_貸出中から貸出可能への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_LOANED;
        $actual = $item->canTransitionTo(AssetItem::STATUS_AVAILABLE);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);
    }

    public function test_貸出中から貸出中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_LOANED;
        $actual = $item->canTransitionTo(AssetItem::STATUS_LOANED);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);
    }

    public function test_貸出中から廃棄への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_LOANED;
        $actual = $item->canTransitionTo(AssetItem::STATUS_DISPOSED);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_LOANED, $item->status);
    }

    public function test_修理中から貸出中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_REPAIRING;
        $actual = $item->canTransitionTo(AssetItem::STATUS_LOANED);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_REPAIRING, $item->status);
    }

    public function test_修理中から修理中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_REPAIRING;
        $actual = $item->canTransitionTo(AssetItem::STATUS_REPAIRING);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_REPAIRING, $item->status);
    }

    public function test_修理中から廃棄への変更を許可する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_REPAIRING;
        $actual = $item->canTransitionTo(AssetItem::STATUS_DISPOSED);

        $this->assertTrue($actual);
        $this->assertSame(AssetItem::STATUS_REPAIRING, $item->status);
    }

    public function test_廃棄から貸出中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_DISPOSED;
        $actual = $item->canTransitionTo(AssetItem::STATUS_LOANED);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_DISPOSED, $item->status);
    }

    public function test_廃棄から修理中への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_DISPOSED;
        $actual = $item->canTransitionTo(AssetItem::STATUS_REPAIRING);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_DISPOSED, $item->status);
    }

    public function test_廃棄から廃棄への変更を拒否する(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_DISPOSED;
        $actual = $item->canTransitionTo(AssetItem::STATUS_DISPOSED);

        $this->assertFalse($actual);
        $this->assertSame(AssetItem::STATUS_DISPOSED, $item->status);
    }

    // 以下追加
    public function test_修理の開始を許可(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_AVAILABLE;
        $actual = $item->canStartRepair();

        $this->assertTrue($actual);
    }

    public function test_修理の開始を拒否(): void
    {
        $statuses = [AssetItem::STATUS_DISPOSED, AssetItem::STATUS_REPAIRING, AssetItem::STATUS_LOANED];
        foreach ($statuses as $status) {
            $item = new AssetItem();
            $item->status = $status;
            $actual = $item->canStartRepair();

            $this->assertFalse($actual);
        }

    }

    public function test_修理を完了して貸出可能へ戻すことを許可(): void
    {
        $item = new AssetItem();
        $item->status = AssetItem::STATUS_REPAIRING;
        $actual = $item->canFinishRepair();

        $this->assertTrue($actual);
    }

    public function test_修理を完了して貸出可能へ戻すことを拒否(): void
    {
        $statuses = [AssetItem::STATUS_DISPOSED, AssetItem::STATUS_LOANED, AssetItem::STATUS_AVAILABLE];
        foreach ($statuses as $status) {
            $item = new AssetItem();
            $item->status = $status;
            $actual = $item->canFinishRepair();

            $this->assertFalse($actual);
        }
    }

    public function test_廃棄を許可(): void
    {
        $statuses = [AssetItem::STATUS_AVAILABLE, AssetItem::STATUS_REPAIRING];
        foreach ($statuses as $status) {
            $item = new AssetItem();
            $item->status = $status;
            $actual = $item->canDispose();

            $this->assertTrue($actual);
        }
    }

    public function test_廃棄を拒否(): void
    {
        $statuses = [AssetItem::STATUS_DISPOSED, AssetItem::STATUS_LOANED];
        foreach ($statuses as $status) {
            $item = new AssetItem();
            $item->status = $status;
            $actual = $item->canDispose();

            $this->assertFalse($actual);
        }
    }
}