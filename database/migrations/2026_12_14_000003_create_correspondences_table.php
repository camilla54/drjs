<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondences', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 12);
            $table->string('reference', 100);
            $table->date('mail_date')->index();
            $table->string('correspondent');
            $table->string('subject');
            $table->string('department', 150)->nullable();
            $table->string('status', 20);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['direction', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondences');
    }
};
