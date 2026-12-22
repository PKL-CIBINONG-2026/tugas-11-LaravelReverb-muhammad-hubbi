<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auto_replies', function (Blueprint $table): void {
            $table->dropColumn('match_type');
        });
    }

    public function down(): void
    {
        Schema::table('auto_replies', function (Blueprint $table): void {
            $table->string('match_type')->default('exact');
        });
    }
};
