<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_permits')) {
            Schema::create('student_permits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->unsignedBigInteger('academic_year_id')->nullable()->index();
                $table->string('type', 30)->default('izin');
                $table->date('start_date');
                $table->date('end_date');
                $table->text('reason');
                $table->string('attachment_path')->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->text('teacher_note')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable()->index();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_permits');
    }
};
