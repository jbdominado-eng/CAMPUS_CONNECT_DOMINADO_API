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
    Schema::create('event_rsvps', function (Blueprint $table) {
        $table->id();
        
        // Foreign keys linking to users and events tables
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('event_id')->constrained()->cascadeOnDelete();
        
        $table->string('status')->default('confirmed');
        $table->timestamp('rsvp_at')->useCurrent();
        
        // Ensure a user cannot RSVP to the same event twice at the database level
        $table->unique(['user_id', 'event_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_rsvps');
    }
};
