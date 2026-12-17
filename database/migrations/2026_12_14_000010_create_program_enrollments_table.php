<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_enrollments', function (Blueprint $table) {
            $table->foreignId('beneficiary_id')->constrained();
            $table->foreignId('youth_program_id')->constrained();
            $table->timestamps();
            $table->primary(['beneficiary_id', 'youth_program_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_enrollments');
    }
};
