<?php

use App\Http\Controllers\AssetApplicationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\TopController;
use App\Http\Controllers\UsageHistoryController;
use App\Http\Controllers\AssetManagementController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\AssetItemController;


Route::get('/', function () {
    return view('welcome');
});
// ログイン画面
Route::get('/login', [LoginController::class, 'index'])
    ->name('login');

// ログイン処理
Route::post('/login', [LoginController::class, 'login']);

Route::middleware('auth')->group(function () {

    // ログアウト処理
    Route::post('/logout', [LoginController::class, 'logout']);

    // トップ画面表示
    Route::get('/top', [TopController::class, 'index'])
        ->middleware('auth');

    // 資産一覧・申請画面表示
    Route::get('/assets', [AssetApplicationController::class, 'index']);

    // 資産一覧・申請画面での消耗品減算処理
    Route::post('/assets/acquire', [AssetApplicationController::class, 'acquire']);

    // 資産一覧・申請画面での貸出資産貸出処理
    Route::post('/assets/borrow', [AssetApplicationController::class, 'borrow']);

    // 利用履歴・返却画面の表示
    Route::get('/histories', [UsageHistoryController::class, 'index']);
    Route::post('/histories/return', [UsageHistoryController::class, 'returnAsset']);

});

// 【管理者用】資産登録・在庫管理画面の表示
Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/admin', [AssetManagementController::class, 'index']);

    Route::post('/admin/assets', [AssetManagementController::class, 'store']);

    Route::get('/admin/assets/{id}/edit', [AssetManagementController::class, 'edit']);
    Route::put('/admin/assets/{id}', [AssetManagementController::class, 'update']);

    Route::patch('/admin/assets/{id}/stock', [AssetManagementController::class, 'updateStock']);
    Route::delete('/admin/assets/{id}', [AssetManagementController::class, 'destroy']);


    // 経理連携用CSV出力バッチ処理
    Route::get('/admin/csv/download', [AssetManagementController::class, 'download']);

    // 新規ユーザー登録画面の表示
    Route::get('/admin/user/create', [UserManagementController::class, 'create']);

    Route::post('/admin/user/create', [UserManagementController::class, 'createUser']);

    // 全ユーザーの一覧表示
    Route::get('/admin/user/index', [UserManagementController::class, 'index']);

    // ユーザーを更新する画面の表示
    Route::get('/admin/user/edit/{user}', [UserManagementController::class, 'edit']);

    Route::put('/admin/user/edit/{user}', [UserManagementController::class, 'editUser']);

    // 個体登録画面の表示
    Route::get('/admin/asset-items/create', [AssetItemController::class, 'create']);

    Route::post('/admin/asset-items', [AssetItemController::class, 'store']);

    // 個体一覧・検索画面一覧
    Route::get('/admin/asset-items', [AssetItemController::class, 'index']);

    // 個体詳細画面を表示
    Route::get('/admin/asset-items/{assetItem}', [AssetItemController::class, 'show']);

    // 個体編集画面を表示
    Route::get('/admin/asset-items/{assetItem}/edit', [AssetItemController::class, 'edit']);

    // 個体編集を行う
    Route::put('/admin/asset-items/{assetItem}', [AssetItemController::class, 'update']);

    // 状態変更を行う
    Route::patch('/admin/asset-items/{assetItem}/status', [AssetItemController::class, 'updateStatus']);

});
