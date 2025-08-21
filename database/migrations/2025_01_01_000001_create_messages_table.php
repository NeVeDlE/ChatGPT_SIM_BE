<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null for assistant/tool/system
            $table->enum('role', ['system','user','assistant','tool'])->default('user');

            // Linked list / tree
            $table->foreignId('parent_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->unsignedBigInteger('root_id')->nullable();   // cache the root message id for fast queries
            $table->unsignedInteger('depth')->default(0);        // distance from root

            // Content as JSON to allow future multimodal parts
            $table->json('content');                             // { type: 'text', 'value': '...' } or array of parts
            $table->enum('status', ['sent','edited','regenerated','draft'])->default('sent');

            // Optional metrics/metadata
            $table->unsignedInteger('tokens_input')->nullable();
            $table->unsignedInteger('tokens_output')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->json('metadata')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index(['chat_id','created_at']);
            $table->index(['root_id','depth']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('messages');
    }
};
