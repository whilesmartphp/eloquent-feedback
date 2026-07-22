<?php

namespace Whilesmart\Feedback\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FeedbackResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'owner_type' => $this->owner_type,
            'owner_id' => $this->owner_id,
            'submission_id' => $this->submission_id,
            'form_key' => $this->form_key,
            'type' => $this->type,
            'status' => $this->status,
            'rating' => $this->rating,
            'sentiment' => $this->sentiment,
            'name' => $this->name,
            'email' => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
            'is_public' => $this->is_public,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
