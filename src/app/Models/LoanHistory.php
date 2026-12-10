<?php

namespace App\Models;
use App\Models\AssetItem;


use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;



class LoanHistory extends Model
{
    use HasFactory;
    protected $table = 'loan_histories';
    protected $primaryKey = 'loan_history_id';

    protected $fillable = [
        'user_id',
        'asset_item_id',
        'loan_date',
        'due_date',
        'return_date',
    ];

    public function assetItems()
    {
        return $this->belongsTo(
            AssetItem::class,
            'asset_item_id',
            'asset_item_id'
        );
    }
    /**
     * トップ画面
     * ログインユーザーの期限超過・未返却件数を取得する
     */
    public static function countOverdue(User $user): int
    {
        $overdueCount = LoanHistory::where('user_id', $user->user_id)
            ->wherenull('return_date')
            ->where('due_date', '<', today())
            ->count();
        return $overdueCount;
    }

    /**
     * ログインユーザーが現在借りている資産を取得する　
     */
    public static function historyData(User $user): LengthAwarePaginator
    {
        return LoanHistory::join(
            'asset_items',
            'loan_histories.asset_item_id',
            '=',
            'asset_items.asset_item_id',
        )
            ->join(
                'assets',
                'asset_items.asset_id',
                '=',
                'assets.asset_id'
            )
            ->join(
                'loan_categories',
                'assets.category_id',
                '=',
                'loan_categories.category_id'
            )
            ->where('loan_histories.user_id', $user->user_id)
            ->whereNull('loan_histories.return_date')
            ->select(
                'loan_histories.*',
                'assets.asset_name',
                'assets.asset_type',
                'loan_categories.category_name',
                'asset_items.management_no'
            )
            ->paginate(10, ['*'], 'current_loan_page')
            ->withQueryString();
    }

    /**
     * ログインユーザーが過去に借りた資産を取得する
     */
    public static function pastHistoryData(User $user): LengthAwarePaginator
    {
        return LoanHistory::join(
            'asset_items',
            'loan_histories.asset_item_id',
            '=',
            'asset_items.asset_item_id'
        )
            ->join(
                'assets',
                'asset_items.asset_id',
                '=',
                'assets.asset_id'
            )
            ->join(
                'loan_categories',
                'assets.category_id',
                '=',
                'loan_categories.category_id'
            )
            ->where('loan_histories.user_id', $user->user_id)
            ->whereNotNull('loan_histories.return_date')
            ->orderByDesc('loan_histories.return_date')
            ->select(
                'loan_histories.*',
                'assets.asset_name',
                'assets.asset_type',
                'loan_categories.category_name'
            )
            ->paginate(10, ['*'], 'past_loan_page')
            ->withQueryString();
    }

    /**
     * 指定した貸出履歴の返却日を現在日時に更新する
     * ここに返却処理と個体状態を更新する処理を行う
     */
    public static function returnAsset(User $user, int $loanHistoryId): LoanHistory
    {
        return DB::transaction(function () use ($user, $loanHistoryId) {
            //貸出履歴を取得
            $loanHistory = LoanHistory::wherekey($loanHistoryId)
                ->where('user_id', $user->user_id)
                ->whereNull('return_date')
                ->first();

            if (!$loanHistory) {
                throw ValidationException::withMessages([
                    'error' => '返却履歴が見つかりません。'
                ]);
            }

            // 対象個体を行ロック付きで取得
            $Item = AssetItem::wherekey($loanHistory->asset_item_id)
                ->lockForUpdate()
                ->first();

            if (!$Item) {
                throw ValidationException::withMessages([
                    'error' => '対象の返却する個体が見つかりません。'
                ]);
            }

            // 貸出履歴を再度行ロック付きで取得し直す
            $loanHistory = LoanHistory::wherekey($loanHistoryId)
                ->where('user_id', $user->user_id)
                ->whereNull('return_date')
                ->lockForUpdate()
                ->first();

            if (!$loanHistory) {
                throw ValidationException::withMessages([
                    'error' => '返却履歴が見つかりません。'
                ]);
            }

            $loanHistory->return_date = now();
            $loanHistory->save();

            
            $Item->status = AssetItem::STATUS_AVAILABLE;
            $Item->save();

            return $loanHistory;
        });

    }



    // ここで貸出登録処理と状態変更処理をまとめて行う
    public static function borrow(User $user, int $assetItemId): LoanHistory
    {
        //個体が貸出可能な状態かを確認する
        return DB::transaction(function () use ($user, $assetItemId) {
            $Item = AssetItem::wherekey($assetItemId)
                ->lockForUpdate()
                ->first();

            if (!$Item) {
                throw ValidationException::withMessages([
                    'error' => '個体が見つかりません。'
                ]);
            }

            if (!$Item->isAvailable()) {
                throw ValidationException::withMessages([
                    'status' => '現在の状況から貸出できません。'
                ]);
            }

            if (LoanHistory::isLoanLocked($user)) {
                throw ValidationException::withMessages([
                    'error' => '7日以上の貸出期限超過があるため、貸出できません。'
                ]);
            }

            $assetId = $Item->asset_id;
            $asset = Asset::findLoan($assetId);

            $dueDate = now()->addDays($asset->max_loan_days);

            $borrowResister = LoanHistory::create([
                'user_id' => $user->user_id,
                'asset_item_id' => $assetItemId,
                'due_date' => $dueDate,
                'loan_date' => now(),
            ]);

            $Item->status = AssetItem::STATUS_LOANED;
            $Item->save();

            return $borrowResister;

        });
    }

    /**
     * 期限超過警告メール
     */
    public static function overdueUsers(): Collection
    {
        return LoanHistory::join('users', 'users.user_id', '=', 'loan_histories.user_id')
            ->join('asset_items', 'asset_items.asset_item_id', '=', 'loan_histories.asset_item_id')
            ->join('assets', 'assets.asset_id', '=', 'asset_items.asset_id')
            ->wherenull('return_date')
            ->where('due_date', '<', today())
            ->select('users.email', 'users.user_name', 'loan_histories.due_date', 'assets.asset_name')
            ->get();
    }

    /**
     * 7日以上返却期限を超過している貸出があるか
     */
    public static function isLoanLocked(User $user): bool
    {
        return LoanHistory::where('user_id', $user->user_id)
            ->wherenull('return_date')
            ->where('due_date', '<=', today()->subDays(7))
            ->exists();
    }

    // 全社員の貸出履歴を表示する 
    public static function currentEmployeeLoans(): Collection
    {
        return LoanHistory::join(
            'asset_items',
            'loan_histories.asset_item_id',
            '=',
            'asset_items.asset_item_id'
        )
            ->join(
                'assets',
                'asset_items.asset_id',
                '=',
                'assets.asset_id'
            )
            ->join(
                'loan_categories',
                'assets.category_id',
                '=',
                'loan_categories.category_id'
            )
            ->join(
                'users',
                'loan_histories.user_id',
                '=',
                'users.user_id'
            )
            ->whereNull('loan_histories.return_date')
            ->select(
                'users.user_id',
                'users.user_name',
                'assets.asset_name',
                'loan_categories.category_name',
                'loan_histories.loan_date',
                'loan_histories.due_date',
                'loan_histories.return_date',
            )
            ->get();
    }
}
