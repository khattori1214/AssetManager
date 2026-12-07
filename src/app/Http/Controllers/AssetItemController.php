<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AssetItem;
use App\Models\Asset;
use App\Http\Requests\StoreAssetItemRequest;
use App\Http\Requests\UpdateAssetItemRequest;
use App\Http\Requests\ChangeAssetItemStatusRequest;
class AssetItemController extends Controller
{
    //個体登録画面を表示
    public function create()
    {
        $assets = Asset::where('asset_type', 'loan')->get();
        return view('admin.asset-items.create', compact('assets'));
    }

    // 検証済みの値をdbに登録
    public function store(StoreAssetItemRequest $request)
    {
        $validated = $request->validated();
        $assetItem = new assetItem();

        $assetItem->createAsset($validated);
        return redirect('/admin/asset-items/create')
            ->with('success', '登録が完了しました。');
    }

    // 個体一覧・検索画面を表示
    // まず検索部分を出す
    public function index(Request $request)
    {

        //リクエストクラスからデータ取得
        $asset_name = $request->input('asset_name');
        $management_no = $request->input('management_no');
        $serial_no = $request->input('serial_no');
        $status = $request->input('status');
        // データをモデルから取得

        $assetItemData = AssetItem::assetItemData($asset_name, $management_no, $serial_no, $status);

        // 検索
        return view('admin.asset-items.index', ['assetItemData' => $assetItemData]);

    }

    // 個体詳細画面を表示
    // 貸出履歴も表示する
    public function show(AssetItem $assetItem)
    {
        $assetItemLoanData = AssetItem::assetItemLoanData($assetItem);
        return view('admin.asset-items.show', compact('assetItem', 'assetItemLoanData'));
    }

    // 個体編集画面を表示
    // 
    public function edit(AssetItem $assetItem)
    {
        return view('admin.asset-items.edit', compact('assetItem'));
    }

    // 個体編集、更新処理を行う
    // 
    public function update(UpdateAssetItemRequest $request, AssetItem $assetItem)
    {
        $validated = $request->validated();

        $assetItem->updateAssetItem($validated);

        return redirect('/admin/asset-items/' . $assetItem->asset_item_id . '/edit')
            ->with('success', '編集に成功しました。');
    }

    // 状態変更処理を行う
    // リクエストクラス、既存の個体の値を受け取り、モデルで状態更新するメソッドに引数をわたす
    // 
    public function updateStatus(ChangeAssetItemStatusRequest $request, AssetItem $assetItem)
    {
        $validated = $request->validated();
        
        match ($validated['status']) {
            AssetItem::STATUS_REPAIRING => $assetItem->startRepair(),
            AssetItem::STATUS_AVAILABLE => $assetItem->finishRepair(),
            AssetItem::STATUS_DISPOSED => $assetItem->dispose($validated['disposed_on']),
        };

        return redirect('/admin/asset-items/' . $assetItem->asset_item_id)
            ->with('success', '状態変更処理に成功しました。');
    }
}