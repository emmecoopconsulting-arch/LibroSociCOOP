<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('training_courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->date('held_on');
            $table->date('expires_on')->nullable();
            $table->timestamps();
        });
        Schema::table('socio_documents', function (Blueprint $table) {
            $table->foreignId('training_course_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['training_course_id', 'socio_id']);
        });
    }

    public function down(): void
    {
        Schema::table('socio_documents', function (Blueprint $table) {
            $table->dropForeign(['training_course_id']);
            $table->dropUnique(['training_course_id', 'socio_id']);
            $table->dropColumn('training_course_id');
        });
        Schema::dropIfExists('training_courses');
    }
};
