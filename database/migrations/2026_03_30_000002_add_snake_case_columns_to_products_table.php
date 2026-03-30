<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite is case-insensitive for identifiers, so adding `name` collides with legacy `Name`.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
        });

        DB::table('products')->update([
            'name' => DB::raw('Name'),
        ]);

        // No foreign keys to add for `products.name`.
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};

