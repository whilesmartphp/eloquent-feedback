<?php

namespace Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Feedback\Models\Feedback;
use Whilesmart\OwnerAccess\Contracts\OwnerAuthorizer;

class FeedbackAuthorizationTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(OwnerAuthorizer::class, new class implements OwnerAuthorizer
        {
            public function authorize(?Authenticatable $user, string $ownerType, mixed $ownerId): bool
            {
                return false;
            }

            public function scope(Builder $query, ?Authenticatable $user, string $ownerTypeColumn = 'owner_type', string $ownerIdColumn = 'owner_id'): Builder
            {
                return $query->whereRaw('0 = 1');
            }
        });
    }

    #[Test]
    public function index_is_scoped_to_nothing_when_the_authorizer_denies(): void
    {
        Feedback::factory()->create(['owner_id' => 1]);

        $this->getJson('/api/feedback')
            ->assertOk()
            ->assertJsonCount(0, 'data.data');
    }

    #[Test]
    public function show_update_and_destroy_are_forbidden_when_the_authorizer_denies(): void
    {
        $feedback = Feedback::factory()->create(['owner_id' => 1]);

        $this->getJson("/api/feedback/{$feedback->id}")->assertForbidden();
        $this->patchJson("/api/feedback/{$feedback->id}", ['status' => 'triaged'])->assertForbidden();
        $this->deleteJson("/api/feedback/{$feedback->id}")->assertForbidden();
    }
}
