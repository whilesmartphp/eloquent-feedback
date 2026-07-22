<?php

namespace Whilesmart\Feedback\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Whilesmart\Feedback\Enums\FeedbackStatus;
use Whilesmart\Feedback\Enums\FeedbackType;
use Whilesmart\Feedback\Enums\Sentiment;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerRequest;

class UpdateFeedbackRequest extends FormRequest
{
    use AuthorizesOwnerRequest;

    public function authorize(): bool
    {
        return $this->authorizeOwnerOfBoundModel('feedback');
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(FeedbackStatus::values())],
            'type' => ['sometimes', Rule::in(FeedbackType::values())],
            'sentiment' => ['nullable', Rule::in(Sentiment::values())],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'is_public' => ['sometimes', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
