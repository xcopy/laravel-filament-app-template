<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('comments') && ! Schema::hasColumn('comments', 'is_system')) {
            Schema::table('comments', function (Blueprint $table) {
                $table->boolean('is_system')
                    ->after('content')
                    ->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('comments') && Schema::hasColumn('comments', 'is_system')) {
            Schema::table('comments', function (Blueprint $table) {
                $table->dropColumn('is_system');
            });
        }
    }
};
