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
        // / `funmate_id` collides with legacy `userID` / `funmateID`.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('fun_mates', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->unsignedBigInteger('funmate_id')->nullable()->after('user_id');
        });

        DB::table('fun_mates')->update([
            'user_id' => DB::raw('userID'),
            'funmate_id' => DB::raw('funmateID'),
        ]);

        Schema::table('fun_mates', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('funmate_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('fun_mates', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['funmate_id']);
            $table->dropColumn(['user_id', 'funmate_id']);
        });
    }
};

