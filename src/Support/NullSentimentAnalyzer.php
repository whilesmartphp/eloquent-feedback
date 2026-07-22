<?php

namespace Whilesmart\Feedback\Support;

use Whilesmart\Feedback\Contracts\SentimentAnalyzer;
use Whilesmart\Feedback\Enums\Sentiment;

class NullSentimentAnalyzer implements SentimentAnalyzer
{
    public function analyze(string $text): ?Sentiment
    {
        return null;
    }
}
