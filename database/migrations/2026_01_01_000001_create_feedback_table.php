<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('feedback.feedback_table', 'feedback'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');

            // Soft link to the eloquent-forms submission this came from. No FK:
            // the forms table is owned by another package.
            $table->unsignedBigInteger('submission_id')->nullable()->index();
            $table->string('form_key')->nullable();

            $table->string('type')->default('general');
            $table->string('status')->default('new');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('sentiment')->nullable();

            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('subject')->nullable();
            $table->text('message')->nullable();

            $table->boolean('is_public')->default(false);
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_type', 'owner_id', 'status']);
            $table->index(['owner_type', 'owner_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('feedback.feedback_table', 'feedback'));
    }
};
