<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_identities', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('guest_name', 100);
            $table->timestamps();
        });

        Schema::create('guest_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guest_identity_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('guest_identity_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('open')->index();
            $table->timestamp('started_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['guest_identity_id', 'status']);
        });

        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('sender_type');
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('client_message_uuid')->nullable();
            $table->unsignedBigInteger('sequence');
            $table->text('body');
            $table->timestamps();
            $table->unique(['conversation_id', 'sequence']);
            $table->unique(['conversation_id', 'client_message_uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('guest_sessions');
        Schema::dropIfExists('guest_identities');
    }
};
