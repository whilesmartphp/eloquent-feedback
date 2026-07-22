<?php

namespace Whilesmart\Feedback\Enums;

enum FeedbackStatus: string
{
    case New = 'new';
    case Triaged = 'triaged';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Declined = 'declined';
    case Archived = 'archived';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
