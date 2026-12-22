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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            // constrained() works out the table from the column name: club_id -> clubs.
            // cascadeOnDelete() deletes a club's events when the club is deleted.
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            // The organizer who created the event.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('venue');
            $table->dateTime('starts_at');
            // null means there is no limit on places.
            $table->unsignedInteger('capacity')->nullable();
            $table->string('poster_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
