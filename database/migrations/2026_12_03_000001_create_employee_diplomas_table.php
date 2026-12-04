<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_diplomas')) {
            Schema::create('employee_diplomas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('level', 20);
                $table->string('institution_name')->nullable();
                $table->string('graduation_year', 10)->nullable();
                $table->string('diploma_number')->nullable();
                $table->string('file_path');
                $table->string('original_filename')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();

                $table->unique(['employee_id', 'level']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_diplomas');
    }
};
