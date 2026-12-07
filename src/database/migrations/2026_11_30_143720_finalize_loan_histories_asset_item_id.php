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
            $table->unsignedInteger('asset_item_id')->nullable(false)->change();

            $table->dropForeign('loan_histories_asset_id_foreign');
            $table->dropColumn('asset_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_histories', function (Blueprint $table) {
            $table->unsignedInteger('asset_item_id')->nullable()->change();

            $table->unsignedInteger('asset_id')->nullable();
        });

        $items = DB::table('asset_items')
            ->get();

        foreach ($items as $item) {
            DB::table('loan_histories')
                ->where('asset_item_id', $item->asset_item_id)
                ->update([
                    'asset_id' => $item->asset_id,
                ]);
        }


        $nullCount = DB::table('loan_histories')
            ->wherenull('asset_id')
            ->count();

        if ($nullCount > 0) {
            throw new \RuntimeException(
                'asset_idがNULLの貸出履歴が残っています。'
            );
        }

        Schema::table('loan_histories', function (Blueprint $table) {

            $table->unsignedInteger('asset_id')
            ->nullable(false)
            ->change();

            $table->foreign('asset_id')
                ->references('asset_id')
                ->on('assets')
                ->restrictOnDelete();
        });

    }
};
