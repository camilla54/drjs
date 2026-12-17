<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports_activities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type', 20);
            $table->string('discipline', 120);
            $table->date('starts_on')->index();
            $table->date('ends_on')->index();
            $table->string('venue');
            $table->string('organizer');
            $table->string('status', 20);
            $table->json('status_history');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sports_activities');
    }
};
