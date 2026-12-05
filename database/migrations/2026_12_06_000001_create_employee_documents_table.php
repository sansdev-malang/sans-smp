<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_documents')) {
            Schema::create('employee_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('sync_uuid', 64)->unique();
                $table->string('category', 30)->index(); // sk | other
                $table->string('title');
                $table->string('document_number', 120)->nullable();
                $table->date('document_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('file_path');
                $table->string('original_filename')->nullable();
                $table->string('mime_type', 100)->default('application/pdf');
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('uploaded_by', 30)->default('unit'); // hrd | unit
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_documents');
    }
};
