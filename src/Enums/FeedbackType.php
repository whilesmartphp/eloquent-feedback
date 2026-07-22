<?php

namespace Whilesmart\Feedback\Enums;

enum FeedbackType: string
{
    case Bug = 'bug';
    case Feature = 'feature';
    case General = 'general';
    case Praise = 'praise';
    case Question = 'question';
    case Nps = 'nps';
    case Testimonial = 'testimonial';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
