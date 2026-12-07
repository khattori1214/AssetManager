<?php

namespace App\Http\Controllers;
use App\Models\Asset;
use App\Models\LoanHistory;
use App\Models\AssetItem;
use Illuminate\Http\Request;
use App\Models\ConsumableHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\AcquireAssetRequest;
use App\Http\Requests\BorrowAssetRequest;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Validation\ValidationException;

class AssetApplicationController extends Controller
{

    /**
     * 資産一覧・申請画面の初期表示
     */
    public function index(Request $request)
    {

        $keyword = $request->input('keyword');
        $assetType = $request->input('asset_type');
        $status = $request->input('status');

        $loanAssetData = Asset::loanAssetData($keyword, $assetType, $status);
        $consumableAssetData = Asset::consumableAssetData($keyword, $assetType, $status);

        $user = Auth::user();
        $overdueCount = LoanHistory::countOverdue($user);
        $isLocked = LoanHistory::isLoanLocked($user);

        return view('assets.index', [
            'loanAssetData' => $loanAssetData,
            'consumableAssetData' => $consumableAssetData,
            'isLocked' => $isLocked,
            'overdueCount' => $overdueCount,
        ]);
    }

    public function acquire(AcquireAssetRequest $request)
    {
        $validated = $request->validated();
        $assetId = $validated['asset_id'];
        $asset = Asset::findConsumable($assetId);
        $user = Auth::user();
        $quantity = $validated['quantity'];

        if (!$asset) {
            return back()->with('error', '資産が見つかりません。');
        }

        // 最大申請数チェック
        if ($validated['quantity'] > $asset->max_request_quantity) {
            return back()->with(
                'error',
                '1回の最大申請数を超えています。'
            );
        }

        // 月1回制限
        $requestedCount = ConsumableHistory::requestedCountThisMonth(
            $user,
            $asset
        );

        if ($requestedCount >= $asset->monthly_request_limit) {
            return back()->with(
                'error',
                'この消耗品は今月すでに申請済みです。'
            );
        }

        DB::transaction(function () use ($assetId, $user, $quantity) {

            $asset = Asset::whereKey($assetId)
                ->where('asset_type', 'consumable')
                ->lockForUpdate()
                ->first();

            if (!$asset) {
                throw ValidationException::withMessages([
                    'error' => '資産が見つかりません'
                ]);
            }

            // 在庫不足
            if ($asset->stock < $quantity) {
                throw ValidationException::withMessages([
                    'error' => '在庫数が不足しています。'
                ]);
            }

            $updated = $asset->decreaseStock(
                $quantity,
            );

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'error' => '在庫の更新に失敗しました。'
                ]);
            }
            ConsumableHistory::registerHistory(
                $user,
                $asset,
                $quantity,
            );

        });

        return back()->with(
            'success',
            '取得申請が完了しました。'
        );

    }
    /**
     * 貸出資産の貸出処理
     */
    public function borrow(BorrowAssetRequest $request)
    {
        $validated = $request->validated();
        $user = Auth::user();
        $userId = $user->user_id;
        $assetItemId = $validated['asset_item_id'];

        loanHistory::borrow(
            $user,
            $assetItemId,
        );

        return back()->with(
            'success',
            '貸出申請が完了しました。'
        );
    }

}
