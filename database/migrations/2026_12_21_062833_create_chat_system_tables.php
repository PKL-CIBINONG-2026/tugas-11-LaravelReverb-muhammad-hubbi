
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('availability_status')->default('available')->index();
            $table->unsignedSmallInteger('max_active_conversations')->default(5);
            $table->timestamps();
        });

        Schema::create('guest_identities', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('guest_name', 100);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guest_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_identity_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')
                ->unique();

            $table->foreignId('guest_identity_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('assigned_agent_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status')
                ->default('pending')
                ->index();

            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('closed_at')->nullable();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('close_reason')->nullable();
            $table->timestamps();
            $table->index(['guest_identity_id', 'status']);
            $table->index(['assigned_agent_id', 'status']);

            $table->unsignedBigInteger('active_guest_identity_id')
                ->nullable()
                ->storedAs("CASE WHEN status IN ('pending', 'open') THEN guest_identity_id ELSE NULL END");

            $table->unique('active_guest_identity_id', 'conversations_one_active_per_guest');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('conversation_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('sender_type');

            $table->foreignId('sender_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->uuid('client_message_uuid')->nullable();
            $table->unsignedBigInteger('sequence');
            $table->string('message_type')->default('text');
            $table->text('body');
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->unique(['conversation_id', 'sequence']);
            $table->unique(['conversation_id', 'client_message_uuid']);

            $table->index(['conversation_id', 'created_at', 'id']);
        });

        Schema::create('conversation_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('conversation_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('agent_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('assignment_type');
            $table->timestamp('assigned_at');
            $table->timestamp('ended_at')->nullable()->index();

            $table->timestamps();

            $table->index(['conversation_id', 'ended_at']);
            $table->index(['agent_id', 'ended_at']);
        });

        Schema::create('auto_reply_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('response');
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
        });

        Schema::create('auto_reply_keywords', function (Blueprint $table) {
            $table->id();

            $table->foreignId('auto_reply_rule_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('keyword');
            $table->string('normalized_keyword')->index();

            $table->timestamps();

            $table->unique([
                'auto_reply_rule_id',
                'normalized_keyword',
            ]);
        });

        Schema::create('blocked_guests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('guest_identity_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('blocked_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('reason');
            $table->string('type');
            $table->timestamp('blocked_at');
            $table->timestamp('expires_at')->nullable()->index();

            $table->foreignId('unblocked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('unblocked_at')->nullable()->index();

            $table->timestamps();

            $table->index([
                'guest_identity_id',
                'unblocked_at',
                'expires_at',
            ]);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');

            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action')->index();
            $table->string('target_type');
            $table->string('target_id');
            $table->json('metadata')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('blocked_guests');
        Schema::dropIfExists('auto_reply_keywords');
        Schema::dropIfExists('auto_reply_rules');
        Schema::dropIfExists('conversation_assignments');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('guest_sessions');
        Schema::dropIfExists('guest_identities');
        Schema::dropIfExists('agent_profiles');
    }
};
