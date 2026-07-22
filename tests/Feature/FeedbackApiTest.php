<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Feedback\Enums\FeedbackStatus;
use Whilesmart\Feedback\Enums\FeedbackType;
use Whilesmart\Feedback\Events\FeedbackStatusChanged;
use Whilesmart\Feedback\Models\Feedback;

class FeedbackApiTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    #[Test]
    public function it_lists_and_filters_feedback_by_type_and_status(): void
    {
        Feedback::factory()->create(['owner_id' => 1, 'type' => FeedbackType::Bug->value, 'status' => FeedbackStatus::New->value]);
        Feedback::factory()->create(['owner_id' => 1, 'type' => FeedbackType::Praise->value, 'status' => FeedbackStatus::New->value]);

        $this->getJson('/api/feedback?owner_type='.urlencode(self::OWNER).'&owner_id=1&type=bug')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.type', 'bug');
    }

    #[Test]
    public function it_shows_a_single_feedback_item(): void
    {
        $feedback = Feedback::factory()->create(['owner_id' => 1, 'message' => 'Loved it']);

        $this->getJson("/api/feedback/{$feedback->id}")
            ->assertOk()
            ->assertJsonPath('data.message', 'Loved it');
    }

    #[Test]
    public function it_updates_status_and_fires_a_status_changed_event(): void
    {
        Event::fake([FeedbackStatusChanged::class]);

        $feedback = Feedback::factory()->create(['owner_id' => 1, 'status' => FeedbackStatus::New->value]);

        $this->patchJson("/api/feedback/{$feedback->id}", ['status' => 'triaged'])
            ->assertOk()
            ->assertJsonPath('data.status', 'triaged');

        Event::assertDispatched(FeedbackStatusChanged::class, function (FeedbackStatusChanged $e) use ($feedback) {
            return $e->feedback->is($feedback)
                && $e->from === FeedbackStatus::New
                && $e->to === FeedbackStatus::Triaged;
        });
    }

    #[Test]
    public function it_does_not_fire_the_event_when_status_is_unchanged(): void
    {
        Event::fake([FeedbackStatusChanged::class]);

        $feedback = Feedback::factory()->create(['owner_id' => 1, 'status' => FeedbackStatus::New->value, 'is_public' => false]);

        $this->patchJson("/api/feedback/{$feedback->id}", ['is_public' => true])
            ->assertOk()
            ->assertJsonPath('data.is_public', true);

        Event::assertNotDispatched(FeedbackStatusChanged::class);
    }

    #[Test]
    public function it_rejects_an_unknown_status(): void
    {
        $feedback = Feedback::factory()->create(['owner_id' => 1]);

        $this->patchJson("/api/feedback/{$feedback->id}", ['status' => 'banana'])
            ->assertStatus(422);
    }

    #[Test]
    public function it_soft_deletes_feedback(): void
    {
        $feedback = Feedback::factory()->create(['owner_id' => 1]);

        $this->deleteJson("/api/feedback/{$feedback->id}")->assertOk();

        $this->assertSoftDeleted('feedback', ['id' => $feedback->id]);
    }

    #[Test]
    public function it_returns_a_summary_with_average_rating_and_breakdowns(): void
    {
        Feedback::factory()->create(['owner_id' => 1, 'type' => FeedbackType::Bug->value, 'status' => FeedbackStatus::New->value, 'rating' => 5]);
        Feedback::factory()->create(['owner_id' => 1, 'type' => FeedbackType::Bug->value, 'status' => FeedbackStatus::Resolved->value, 'rating' => 1]);

        $this->getJson('/api/feedback/summary?owner_type='.urlencode(self::OWNER).'&owner_id=1')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.average_rating', 3)
            ->assertJsonPath('data.by_type.bug', 2)
            ->assertJsonPath('data.by_status.new', 1)
            ->assertJsonPath('data.nps', 0);
    }

    #[Test]
    public function testimonials_endpoint_returns_only_public_feedback_for_the_owner(): void
    {
        Feedback::factory()->testimonial()->create(['owner_id' => 1, 'message' => 'Best tool ever']);
        Feedback::factory()->create(['owner_id' => 1, 'is_public' => false, 'message' => 'private note']);
        Feedback::factory()->testimonial()->create(['owner_id' => 2, 'message' => 'other tenant']);

        $this->getJson('/api/testimonials?owner_type='.urlencode(self::OWNER).'&owner_id=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.message', 'Best tool ever');
    }

    #[Test]
    public function testimonials_endpoint_requires_an_owner(): void
    {
        $this->getJson('/api/testimonials')->assertStatus(422);
    }
}
