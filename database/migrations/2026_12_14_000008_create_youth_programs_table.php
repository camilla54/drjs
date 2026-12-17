<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youth_programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('objectives');
            $table->string('manager');
            $table->date('starts_on')->index();
            $table->date('ends_on');
            $table->string('status', 20)->index();
            $table->unsignedTinyInteger('progress');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youth_programs');
    }
};
