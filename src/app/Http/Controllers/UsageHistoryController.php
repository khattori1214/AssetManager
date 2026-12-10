<?php

namespace App\Http\Controllers;

use App\Models\ConsumableHistory;
use App\Models\LoanHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;


class UsageHistoryController extends Controller
{
    //利用履歴・返却画面一覧表示
    public function index()
    {
        $user = Auth::user();
        $userId = $user->user_id;
        $consumableHistoryData = ConsumableHistory::historyData($user);
        $loanHistoryData = LoanHistory::historyData($user);
        $pastLoanHistoryData = LoanHistory::pastHistoryData($user);

        // 返却期限超過
        $overdueCount = LoanHistory::countOverdue($user);

        return view('histories.index', ['consumableHistoryData' => $consumableHistoryData, 'loanHistoryData' => $loanHistoryData, 'pastLoanHistoryData' => $pastLoanHistoryData, 'overdueCount' => $overdueCount]);

    }


    public function returnAsset(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate(['loan_history_id' => ['required', 'integer'],]);
        $loanHistoryId = $validated['loan_history_id'];

        $history = LoanHistory::wherekey($loanHistoryId)
            ->where('user_id', $user->user_id)
            ->whereNull('return_date')
            ->first();

        if (!$history) {
            throw ValidationException::withMessages([
                'error' => '返却できる貸出履歴が見つかりません。'
            ]);
        }

        $history->returnAsset($user);

        return back()->with(
            'success',
            '返却が完了しました。'
        );
    }
}


