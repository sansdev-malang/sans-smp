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
        if (! Schema::hasTable('cbt_exam_results')) {
            Schema::create('cbt_exam_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->string('subject_name');
                $table->string('assessment_type'); // Formatif, Sumatif Lingkup Materi, STS, SAS
                $table->string('exam_title');      // misal PTS Matematika Ganjil
                $table->date('exam_date');
                $table->decimal('score', 5, 2);
                $table->decimal('max_score', 5, 2)->default(100.00);
                $table->decimal('class_average', 5, 2)->nullable();
                $table->string('status')->nullable(); // Tuntas, Tuntas Sangat Baik, Perlu Bimbingan
                $table->text('note')->nullable();     // Catatan guru / evaluasi
                $table->unsignedBigInteger('cbt_exam_id')->nullable()->index();
                $table->timestamps();

                $table->index(['student_id', 'assessment_type']);
                $table->index(['student_id', 'exam_date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cbt_exam_results');
    }
};
