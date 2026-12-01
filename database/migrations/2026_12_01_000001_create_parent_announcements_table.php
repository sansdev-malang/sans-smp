<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('parent_announcements')) {
            Schema::create('parent_announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->longText('content');
                $table->string('category', 50)->default('umum');
                $table->string('target_type', 20)->default('all'); // 'all' atau 'classrooms'
                $table->json('target_classroom_ids')->nullable();
                $table->string('attachment')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_pinned')->default(false);
                $table->dateTime('publish_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_announcements');
    }
};
