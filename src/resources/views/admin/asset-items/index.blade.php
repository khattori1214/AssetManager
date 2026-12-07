@extends('layouts.app')

@section('content')
    <div class="content-area">
        <a href="/admin/asset-items">
            <h1>個体一覧・検索画面</h1>
        </a>

        {{-- 成功メッセージ --}}
        @if (session('success'))
            <div>
                {{ session('success') }}
            </div>
        @endif

        {{-- エラーメッセージ --}}
        @if (session('error'))
            <div>
                {{ session('error') }}
            </div>
        @endif

        {{-- バリデーションエラー --}}
        @if ($errors->any())
            <div>
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- 検索フォーム --}}
        <div class="box">
            <form action="/admin/asset-items" method="get">
                <h2>検索条件</h2>

                <div>
                    <label for="asset_name">資産名</label>

                    <input type="text" id="asset_name" name="asset_name" value="{{ request('asset_name') }}" maxlength="50"
                        placeholder="例:PC">
                </div>

                <div>
                    <label for="management_no">管理番号</label>

                    <input type="text" id="management_no" name="management_no" value="{{ request('management_no') }}"
                        maxlength="50" placeholder="例:PC-001">
                </div>

                <div>
                    <label for="serial_no">シリアル番号</label>

                    <input type="text" id="serial_no" name="serial_no" value="{{ request('serial_no') }}" maxlength="50"
                        placeholder="例:シリアル番号を入力">
                </div>

                <div>
                    <label for="status">状態</label>

                    <select id="status" name="status">
                        <option value="">すべて</option>

                        <option value="available" @selected(request('status') === 'available')>
                            利用可能
                        </option>

                        <option value="loaned" @selected(request('status') === 'loaned')>
                            貸出中
                        </option>

                        <option value="repairing" @selected(request('status') === 'repairing')>
                            修理中
                        </option>

                        <option value="disposed" @selected(request('status') === 'disposed')>
                            廃棄済み
                        </option>
                    </select>
                </div>

                <button type="submit" id="searchBtn">
                    検索
                </button>
            </form>
        </div>

        {{-- 個体一覧 --}}
        <h2>個体一覧</h2>

        <table border="1">
            <thead>
                <tr>
                    <th>資産名</th>
                    <th>管理番号</th>
                    <th>シリアル番号</th>
                    <th>状態</th>
                    <th>取得日</th>
                    <th>現在の利用者</th>
                    <th>個体詳細画面へ</th>
                    <th>個体編集画面へ</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($assetItemData as $assetItem)
                    <tr>
                        <td>{{ $assetItem->asset_name }}</td>
                        <td>{{ $assetItem->management_no }}</td>
                        <td>{{ $assetItem->serial_no }}</td>
                        <td>{{ $assetItem->status }}</td>
                        <td>{{ $assetItem->acquired_on }}</td>
                        <td>{{ $assetItem->user_name }}</td>
                        <td>
                        <a href="/admin/asset-items/{{ $assetItem->asset_item_id }}">
                            詳細
                        </a>
                        </td>
                        <td>
                        <a href="/admin/asset-items/{{ $assetItem->asset_item_id }}/edit">
                            編集
                        </a>
                        </td>
                    </tr>
                @empty
                @endforelse
            </tbody>
        </table>

        <div class="pagination-wrapper">
            {{ $assetItemData->links('pagination::bootstrap-4') }}
        </div>

    </div>
@endsection