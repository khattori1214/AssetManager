@extends('layouts.app')

@section('content')
    <div class="content-area">
        <a href="/admin/asset-items/{{ $assetItem->asset_item_id }}">
            <h1>個体詳細画面</h1>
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

        {{-- 詳細情報 --}}
        <h2>詳細情報</h2>

        <table border="1">
            <thead>
                <tr>
                    <th>資産名</th>
                    <th>管理番号</th>
                    <th>シリアル番号</th>
                    <th>状態</th>
                    <th>取得日</th>
                    <th>現在の利用者</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>{{ $assetItem->asset->asset_name }}</td>
                    <td>{{ $assetItem->management_no }}</td>
                    <td>{{ $assetItem->serial_no }}</td>
                    <td>{{ $assetItem->status }}</td>
                    <td>{{ $assetItem->acquired_on }}</td>
                    <td>{{ $assetItem->user_name }}</td>
                </tr>
            </tbody>
        </table>

        {{-- 状態変更 --}}
        <h2>状態変更</h2>
        <form method="POST" action="/admin/asset-items/{{ $assetItem->asset_item_id }}/status">
            @csrf
            @method('PATCH')
            <div>
                <label for="status">変更後の状態</label>

                <select id="status" name="status" @disabled($assetItem->status === 'loaned' || $assetItem->status === 'disposed')>

                    <option value="">選択してください</option>

                    @if ($assetItem->status === 'available')
                        <option value="repairing">
                            repairing(修理中)
                        </option>
                        <option value="disposed">
                            disposed(廃棄済み)
                        </option>
                    @endif

                    @if ($assetItem->status === 'repairing')
                        <option value="available">
                            available(利用可能)
                        </option>
                        <option value="disposed">
                            disposed(廃棄済み)
                        </option>
                    @endif

                </select>
                <div>
                    <div>
                        <label for="disposed_on">廃棄日(状態を廃棄済にする場合は必須)</label>
                        <input type="date" id="disposed_on" name="disposed_on">
                    </div>
                </div>
            </div>
            <br>
            <button type="submit">登録</button>
        </form>

        {{-- 貸出履歴 --}}
        <h2>貸出履歴</h2>

        <table border="1">
            <thead>
                <tr>
                    <th>借りた人</th>
                    <th>貸出日</th>
                    <th>返却期限</th>
                    <th>返却日</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($assetItemLoanData as $loanData)
                    <tr>
                        <td>{{ $loanData->user_name }}</td>
                        <td>{{ $loanData->loan_date }}</td>
                        <td>{{ $loanData->due_date }}</td>
                        <td>{{ $loanData->return_date }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>




    </div>
@endsection