<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class AssetItem extends Model
{
    protected $table = 'asset_items';

    protected $primaryKey = 'asset_item_id';

    protected $fillable = [
        'asset_id',
        'management_no',
        'serial_no',
        'acquired_on',
        'disposed_on',
        'note',
    ];

    protected $casts = [
        'acquired_on' => 'date',
        'disposed_on' => 'date'
    ];


    public function asset()
    {
        return $this->belongsto(
            Asset::class,
            'asset_id',
            'asset_id'
        );
    }

    public function loan_history()
    {
        return $this->hasMany(
            LoanHistory::class,
            'asset_item_id',
            'asset_item_id'
        );
    }

    public function createAsset(array $validated): AssetItem
    {
        $this->fill($validated);
        $this->status = 'available';
        $this->save();

        return $this;
    }

    // 個体検索を行う
    public static function assetItemData($asset_name, $management_no, $serial_no, $status)
    {
        $query = AssetItem::join('assets', 'assets.asset_id', '=', 'asset_items.asset_id')
            ->leftjoin('loan_histories', function ($join) {
                $join->on('loan_histories.asset_item_id', '=', 'asset_items.asset_item_id');
                $join->wherenull('loan_histories.return_date');
            })
            ->leftjoin('users', 'users.user_id', 'loan_histories.user_id')

            ->select('assets.asset_name', 'asset_items.management_no', 'asset_items.serial_no', 'asset_items.status', 'asset_items.acquired_on', 'users.user_name', 'asset_items.asset_item_id');

        if (!empty($asset_name)) {
            $asset_name = addcslashes($asset_name, '\\%_');
            $query->where(
                'assets.asset_name',
                'like',
                '%' . $asset_name . '%'
            );
        }

        if (!empty($management_no)) {
            $management_no = addcslashes($management_no, '\\%_');
            $query->where(
                'asset_items.management_no',
                'like',
                '%' . $management_no . '%'
            );
        }

        if (!empty($serial_no)) {

            $serial_no = addcslashes($serial_no, '\\%_');
            $query->where(
                'asset_items.serial_no',
                'like',
                '%' . $serial_no . '%'
            );
        }

        if (!empty($status)) {
            $query->where(
                'asset_items.status',
                '=',
                $status
            );
        }
        return $query
            ->paginate(10)
            ->withQueryString();
    }

    // 個体詳細画面で表示する貸出履歴を取得する
    // loanhistories,usersテーブルを結合
    public static function assetItemLoanData($assetItem)
    {
        $query = AssetItem::join('loan_histories', 'asset_items.asset_item_id', 'loan_histories.asset_item_id')
            ->join('users', 'loan_histories.user_id', 'users.user_id')
            ->where('asset_items.asset_item_id', $assetItem->asset_item_id)
            ->select('users.user_name', 'loan_histories.loan_date', 'loan_histories.due_date', 'loan_histories.return_date')
            ->orderByDesc('loan_histories.loan_date');
        return $query->get();
    }

    // 個体編集画面で取得したデータの編集を行う
    public function updateAssetItem(array $validated): AssetItem
    {
        $this->fill($validated);
        $this->save();

        return $this;
    }

    // 個体状態を変更する

    public function updateStatus(array $validated)
    {
        DB::transaction(function () use ($validated) {

            $Item = AssetItem::whereKey($this->asset_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $canChange = $Item->canTransitionTo($validated['status']);

            if ($canChange === false) {
                throw ValidationException::withMessages([
                    'status' => '現在の状態から変更できません。'
                ]);
            }

            $Item->status = $validated['status'];

            if ($validated['status'] === 'disposed') {
                $Item->disposed_on = $validated['disposed_on'];
            } else {
                $Item->disposed_on = null;
            }

            $Item->save();

        });
    }

    // 個体が更新できるかどうかを判定するメソッドを切り出す
    public function canTransitionTo(string $status): bool
    {
        if ($this->status === 'available') {
            //　変更後の値
            if ($status === 'repairing' || $status === 'disposed') {
                return true;
            }
        }

        if ($this->status === 'repairing') {
            if ($status === 'available' || $status === 'disposed') {
                return true;
            }

        }

        return false;
    }

    // 個体の管理状態変更を実装
    public function markAsLoaned($assetItemId): void
    {
        $this->status='loaned';
        $this->save();
    }

    // 個体の管理状態変更を実装
    public function markAsAvailable($assetItemId): void
    {
        $this->status='available';
        $this->save();
    }
}
