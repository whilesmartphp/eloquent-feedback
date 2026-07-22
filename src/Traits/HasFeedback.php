<?php

namespace Whilesmart\Feedback\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Whilesmart\Feedback\Models\Feedback;

trait HasFeedback
{
    public function feedback(): MorphMany
    {
        return $this->morphMany(Feedback::class, 'owner');
    }
}
