<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports_organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('type', 20);
            $table->string('registration_number', 100)->nullable()->unique();
            $table->string('discipline', 120)->index();
            $table->string('municipality', 150)->index();
            $table->string('address')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sports_organizations');
    }
};
