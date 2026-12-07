<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('loan_histories', function (Blueprint $table) {
            $table->unsignedInteger('asset_item_id')->nullable();

            $table->foreign('asset_item_id')
                ->references('asset_item_id')
                ->on('asset_items')
                ->restrictOnDelete();

        });

        $assets = DB::table('assets')
            ->where('asset_type', 'loan')
            ->get();

        foreach ($assets as $asset) {
            $isLoaned = DB::table('loan_histories')
                ->where('asset_id', $asset->asset_id)
                ->whereNull('return_date')
                ->exists();

            DB::table('asset_items')->insert([
                'asset_id' => $asset->asset_id,
                'management_no' => 'MIG-' . $asset->asset_id,
                'serial_no' => null,
                'status' => $isLoaned ? 'loaned' : 'available',
                'note' => 'データ移行時に仮登録。実物との照合が必要',
                'created_at' => NOW(),
                'updated_at' => NOW(),
            ]);
        }

        // 仮個体を取得
        $items = DB::table('asset_items')
            ->where('management_no', 'like', 'MIG-%')
            ->get();

        foreach ($items as $item) {
            DB::table('loan_histories')
                ->where('asset_id', $item->asset_id)
                ->update([
                    'asset_item_id' => $item->asset_item_id,
                ]);
        }

        $nullCount = DB::table('loan_histories')
            ->wherenull('asset_item_id')
            ->count();

        if ($nullCount > 0) {
            throw new \RuntimeException(
                'asset_item_idがNULLの貸出履歴が残っています。'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_histories', function (Blueprint $table) {
            $table->dropForeign('loan_histories_asset_item_id_foreign');
            $table->dropColumn('asset_item_id');
        });

        DB::table('asset_items')
                ->where('management_no', 'like', 'MIG-%')
                ->delete();
    }
};
