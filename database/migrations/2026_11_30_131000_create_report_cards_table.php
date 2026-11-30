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
        if (! Schema::hasTable('report_cards')) {
            Schema::create('report_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->string('semester')->default('ganjil'); // ganjil / genap
                $table->string('report_type')->default('reguler'); // reguler, mengaji, mid, akhir
                $table->date('report_date')->nullable();
                $table->string('homeroom_teacher_name')->nullable();
                $table->string('principal_name')->nullable();
                $table->json('grades_summary')->nullable(); // Nilai mapel & capaian kompetensi
                $table->json('attendance_summary')->nullable(); // Sakit, izin, alpa
                $table->json('extracurriculars')->nullable(); // Nilai ekstrakurikuler
                $table->text('homeroom_notes')->nullable(); // Catatan wali kelas
                $table->string('pdf_file')->nullable(); // File PDF rapor resmi
                $table->string('status')->default('approved'); // approved, published
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'academic_year_id', 'semester']);
                $table->index(['student_id', 'report_type']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};
