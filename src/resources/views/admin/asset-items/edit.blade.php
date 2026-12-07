@extends('layouts.app')

@section('content')


    <div class="content-area">

        <h1>個体編集画面</h1>

        <form method="POST" action="/admin/asset-items/{{ $assetItem->asset_item_id }}">
            @csrf
            @method('PUT')
            <label>資産名:
                <input type="text" value="{{ $assetItem->asset->asset_name }}" readonly>
            </label>
            <br>
            <label>管理番号:
                <input type="text" name="management_no" value="{{ old('management_no', $assetItem->management_no) }}">
            </label>
            <br>
            <label>シリアル番号:
                <input type="text" name="serial_no" value="{{ old('serial_no', $assetItem->serial_no) }}">
            </label>
            <br>
            <label>取得日:
                <input type="date" name="acquired_on" value="{{ old('acquired_on', $assetItem->acquired_on) }}">
            </label>
            <br>
            <label>備考:
                <input type="text" name="note">
            </label>
            <br>
            <button type="submit">登録</button>
        </form>
@endsection