<?php

namespace Whilesmart\Feedback\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Whilesmart\Feedback\Enums\FeedbackStatus;
use Whilesmart\Feedback\Enums\FeedbackType;
use Whilesmart\Feedback\Models\Feedback;

class FeedbackFactory extends Factory
{
    protected $model = Feedback::class;

    public function definition(): array
    {
        return [
            'owner_type' => 'App\\Models\\Workspace',
            'owner_id' => 1,
            'type' => $this->faker->randomElement(FeedbackType::values()),
            'status' => FeedbackStatus::New->value,
            'rating' => $this->faker->numberBetween(1, 5),
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'message' => $this->faker->sentence(),
        ];
    }

    public function testimonial(): static
    {
        return $this->state(fn () => [
            'type' => FeedbackType::Testimonial->value,
            'is_public' => true,
            'rating' => 5,
        ]);
    }
}
