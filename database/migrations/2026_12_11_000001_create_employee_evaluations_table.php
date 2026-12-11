<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_evaluations')) {
            Schema::create('employee_evaluations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('hrd_evaluation_id')->unique();
                $table->unsignedBigInteger('employee_id')->index();
                $table->string('employee_email')->nullable();
                $table->date('evaluation_date');
                $table->text('case_title');
                $table->text('evaluation_result');
                $table->text('follow_up');
                $table->string('status', 30)->default('monitoring');
                $table->string('creator_name')->nullable();
                $table->timestamp('acknowledged_at')->nullable()->index();
                $table->unsignedBigInteger('acknowledged_by_user_id')->nullable();
                $table->string('acknowledged_by_name')->nullable();
                $table->timestamp('synced_back_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_evaluations');
    }
};
