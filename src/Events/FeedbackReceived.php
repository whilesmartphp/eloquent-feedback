<?php

namespace Whilesmart\Feedback\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Feedback\Models\Feedback;

class FeedbackReceived
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public Feedback $feedback) {}
}
