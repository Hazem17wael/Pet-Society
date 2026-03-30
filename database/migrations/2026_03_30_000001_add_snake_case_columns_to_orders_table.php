<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite is case-insensitive for identifiers, so adding `user_id`
        // collides with legacy `UserID`. Skip these "add column" migrations.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            // Add new snake_case columns without removing the old ones.
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->decimal('total_price', 8, 2)->nullable()->after('user_id');
        });

        // Backfill from existing mixed-case columns.
        DB::table('orders')->update([
            'user_id' => DB::raw('UserID'),
            'total_price' => DB::raw('TotalPrice'),
        ]);

        // Add foreign key for referential integrity.
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            // Laravel requires dropping the FK before dropping the column.
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'total_price']);
        });
    }
};

