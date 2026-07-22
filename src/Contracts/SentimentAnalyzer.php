<?php

namespace Whilesmart\Feedback\Contracts;

use Whilesmart\Feedback\Enums\Sentiment;

interface SentimentAnalyzer
{
    /**
     * Classify the feeling of a piece of feedback text. Return null when the
     * text cannot be classified so the host can leave sentiment unset.
     */
    public function analyze(string $text): ?Sentiment;
}
