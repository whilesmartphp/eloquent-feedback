<?php

namespace Whilesmart\Feedback\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Feedback\Enums\FeedbackStatus;
use Whilesmart\Feedback\Models\Feedback;

class FeedbackStatusChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Feedback $feedback,
        public FeedbackStatus $from,
        public FeedbackStatus $to,
    ) {}
}
