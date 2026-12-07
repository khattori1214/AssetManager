@extends('layouts.app')

@section('content')


    <div class="content-area">

        <h1>個体登録画面</h1>

        <form method="POST" action="/admin/asset-items">
            @csrf
            <label>資産マスタ:
                <select type="text" name="asset_id">
                    @foreach ($assets as $asset)
                        <option value="{{$asset->asset_id}}">
                            {{$asset->asset_name}}
                        </option>
                    @endforeach
                </select>
            </label>
            <br>
            <label>管理番号:
                <input type="text" name="management_no">
            </label>
            <br>
            <label>シリアル番号:
                <input type="text" name="serial_no">
            </label>
            <br>
            <label>取得日:
                <input type="date" name="acquired_on">
            </label>
            <br>
            <label>備考:
                <input type="text" name="note">
            </label>
            <br>
            <button type="submit">登録</button>
        </form>
@endsection