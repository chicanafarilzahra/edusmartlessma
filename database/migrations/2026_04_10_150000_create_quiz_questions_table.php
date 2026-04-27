<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajar_id')->constrained('pengajar')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('tingkat', 2);
            $table->text('question');
            $table->json('options');
            $table->unsignedTinyInteger('answer_index');
            $table->text('explanation');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['subject_id', 'tingkat', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};
