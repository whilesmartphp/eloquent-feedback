<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Feedback\Contracts\SentimentAnalyzer;
use Whilesmart\Feedback\Enums\Sentiment;
use Whilesmart\Feedback\Events\FeedbackReceived;
use Whilesmart\Forms\Events\FormSubmittedEvent;
use Whilesmart\Forms\Models\Form;
use Whilesmart\Forms\Models\FormSubmission;

class FeedbackFromSubmissionTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('feedback.forms', [
            'nps' => 'nps',
            'bug-report' => 'bug',
        ]);
    }

    private function form(string $key): Form
    {
        $form = new Form(['key' => $key, 'name' => ucfirst($key)]);
        $form->owner_type = self::OWNER;
        $form->owner_id = 1;
        $form->save();

        return $form;
    }

    private function submit(Form $form, array $payload, array $attributes = []): FormSubmission
    {
        return FormSubmission::create(array_merge([
            'form_id' => $form->id,
            'payload' => $payload,
        ], $attributes));
    }

    #[Test]
    public function it_records_feedback_when_a_mapped_form_is_submitted(): void
    {
        $form = $this->form('nps');
        $submission = $this->submit($form, ['rating' => 5, 'message' => 'Superb'], [
            'message' => 'Superb',
            'name' => 'Ada',
            'email' => 'ada@example.com',
        ]);

        FormSubmittedEvent::dispatch($submission);

        $this->assertDatabaseHas('feedback', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'submission_id' => $submission->id,
            'form_key' => 'nps',
            'type' => 'nps',
            'rating' => 5,
            'message' => 'Superb',
            'email' => 'ada@example.com',
        ]);
    }

    #[Test]
    public function it_ignores_a_submission_whose_form_is_not_mapped(): void
    {
        $form = $this->form('contact');
        $submission = $this->submit($form, ['message' => 'hello'], ['message' => 'hello']);

        FormSubmittedEvent::dispatch($submission);

        $this->assertDatabaseCount('feedback', 0);
    }

    #[Test]
    public function it_dispatches_feedback_received(): void
    {
        Event::fake([FeedbackReceived::class]);

        $form = $this->form('bug-report');
        $submission = $this->submit($form, ['message' => 'crash'], ['message' => 'crash']);

        FormSubmittedEvent::dispatch($submission);

        Event::assertDispatched(FeedbackReceived::class);
    }

    #[Test]
    public function it_runs_the_message_through_the_bound_sentiment_analyzer(): void
    {
        $this->app->instance(SentimentAnalyzer::class, new class implements SentimentAnalyzer
        {
            public function analyze(string $text): ?Sentiment
            {
                return Sentiment::Positive;
            }
        });

        $form = $this->form('nps');
        $submission = $this->submit($form, ['rating' => 5, 'message' => 'Love it'], ['message' => 'Love it']);

        FormSubmittedEvent::dispatch($submission);

        $this->assertDatabaseHas('feedback', [
            'submission_id' => $submission->id,
            'sentiment' => 'positive',
        ]);
    }
}
