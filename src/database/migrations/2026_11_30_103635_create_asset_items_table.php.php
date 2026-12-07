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
        Schema::create('asset_items', function (Blueprint $table) {
            $table->increments('asset_item_id');
            $table->unsignedInteger('asset_id');
            $table->string('management_no', 64)->unique();
            $table->string('serial_no', 128)->nullable()->unique();
            $table->string('status', 20)->default('available');
            $table->date('acquired_on')->nullable();
            $table->date('disposed_on')->nullable();
            $table->string('note', 1000)->nullable();
            $table->timestamp('created_at');
            $table->timestamp('updated_at');

            $table->foreign('asset_id')
                ->references('asset_id')
                ->on('assets')
                ->restrictOnDelete();

            $table->index(['asset_id', 'status'], 'idx_asset_items_asset_status');

        });

        DB::statement("
            ALTER TABLE asset_items
            ADD CONSTRAINT chk_asset_items_status
            CHECK (status IN ('available', 'loaned', 'repairing', 'disposed'))
            ");


        DB::statement("
            ALTER TABLE asset_items
            ADD CONSTRAINT chk_asset_items_disposed_on
            CHECK (
            (status = 'disposed' AND disposed_on IS NOT NULL)
            OR
            (status <> 'disposed' AND disposed_on IS NULL)
            )
            ");

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_items');
    }
};
