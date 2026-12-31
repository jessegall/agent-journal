<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * The unanswered messages or questions of one source that waited longest, and their total.
 */
final class AwaitedAnswers extends JournalDto
{
    /**
     * @param  list<AwaitedAnswer>  $answers
     * @param  int  $count
     */
    public function __construct(public readonly array $answers, public readonly int $count) {}
}
