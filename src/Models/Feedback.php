<?php

namespace Whilesmart\Feedback\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Whilesmart\Feedback\Database\Factories\FeedbackFactory;
use Whilesmart\Feedback\Enums\FeedbackStatus;
use Whilesmart\Feedback\Enums\FeedbackType;
use Whilesmart\Feedback\Enums\Sentiment;
use Whilesmart\Forms\Models\FormSubmission;

class Feedback extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $attributes = [
        'type' => 'general',
        'status' => 'new',
        'is_public' => false,
    ];

    protected $casts = [
        'type' => FeedbackType::class,
        'status' => FeedbackStatus::class,
        'sentiment' => Sentiment::class,
        'rating' => 'integer',
        'is_public' => 'boolean',
        'metadata' => 'array',
    ];

    public function getTable(): string
    {
        return config('feedback.feedback_table', 'feedback');
    }

    protected static function newFactory(): FeedbackFactory
    {
        return FeedbackFactory::new();
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The eloquent-forms submission this feedback was distilled from, when it
     * originated from a form rather than being logged directly.
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }
}
