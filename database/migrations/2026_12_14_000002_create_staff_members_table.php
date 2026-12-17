<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('matricule', 50)->unique();
            $table->string('last_name', 120);
            $table->string('first_name', 120)->nullable();
            $table->string('position', 150);
            $table->string('department', 150)->index();
            $table->date('start_date')->nullable();
            $table->string('status', 30);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_members');
    }
};
