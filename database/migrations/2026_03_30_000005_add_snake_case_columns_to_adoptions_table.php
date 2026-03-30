<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite is case-insensitive for identifiers, so adding `owner_id`
        // collides with legacy `ownerID`.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('adoptions', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_id')->nullable()->after('id');
        });

        DB::table('adoptions')->update([
            'owner_id' => DB::raw('ownerID'),
        ]);

        Schema::table('adoptions', function (Blueprint $table) {
            $table->foreign('owner_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('adoptions', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->dropColumn('owner_id');
        });
    }
};

