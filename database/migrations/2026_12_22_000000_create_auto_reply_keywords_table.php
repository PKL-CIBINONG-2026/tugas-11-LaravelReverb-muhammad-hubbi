<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_reply_keywords', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('auto_reply_id')->constrained()->cascadeOnDelete();
            $table->string('keyword')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_reply_keywords');
    }
};
