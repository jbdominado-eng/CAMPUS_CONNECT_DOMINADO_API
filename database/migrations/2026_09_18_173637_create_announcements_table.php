<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id(); // Primary key (BIGINT UNSIGNED)
            
            // Foreign key referencing users.id. cascadeOnDelete() removes the announcement if the user is deleted.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); 
            
            $table->string('title');
            $table->text('body');
            $table->string('category', 100);
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('expires_at')->nullable();
            
            $table->timestamps(); // Generates created_at and updated_at
            
            // Indexes speed up filtering queries
            $table->index('category');
            $table->index('is_pinned');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
