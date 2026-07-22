<?php

namespace Whilesmart\Feedback\Listeners;

use Whilesmart\Feedback\Contracts\SentimentAnalyzer;
use Whilesmart\Feedback\Events\FeedbackReceived;
use Whilesmart\Feedback\Models\Feedback;
use Whilesmart\Forms\Events\FormSubmittedEvent;

class RecordFeedbackFromSubmission
{
    public function __construct(private SentimentAnalyzer $sentiment) {}

    public function handle(FormSubmittedEvent $event): void
    {
        $submission = $event->submission;
        $form = $submission->form;

        $key = $form?->key ?? data_get($submission->payload, '_form');
        $type = $this->resolveType($key);

        if ($type === null) {
            return;
        }

        $ownerType = $form?->owner_type;
        $ownerId = $form?->owner_id;

        if ((blank($ownerType) || blank($ownerId)) && config('feedback.require_owner', true)) {
            return;
        }

        $message = $submission->message ?: data_get($submission->payload, 'message');
        $rating = $this->resolveRating($submission);

        $sentiment = filled($message) ? $this->sentiment->analyze((string) $message) : null;

        $feedback = Feedback::create([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'submission_id' => $submission->getKey(),
            'form_key' => $key,
            'type' => $type,
            'rating' => $rating,
            'sentiment' => $sentiment,
            'name' => $submission->name,
            'email' => $submission->email,
            'subject' => $submission->subject,
            'message' => $message,
        ]);

        FeedbackReceived::dispatch($feedback);
    }

    private function resolveType(?string $key): ?string
    {
        $map = config('feedback.forms', []);

        if ($key !== null && isset($map[$key])) {
            return $map[$key];
        }

        if (config('feedback.capture_unmapped', false)) {
            return config('feedback.default_type', 'general');
        }

        return null;
    }

    private function resolveRating($submission): ?int
    {
        $field = config('feedback.rating_field', 'rating');
        $value = data_get($submission->payload, $field);

        return is_numeric($value) ? (int) $value : null;
    }
}
