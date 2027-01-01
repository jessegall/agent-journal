<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * A brief about a record its agent holds as a goal, which waits while the goal does.
 */
final class CoveredBrief extends JournalDto
{
    /**
     * @param  string  $messageId  the brief
     * @param  RecordReference  $record  what it is about
     * @param  bool  $isPaused  whether the goal waits
     * @param  Option<string>  $label  how a short line names the record
     */
    public function __construct(
        public readonly string $messageId,
        public readonly RecordReference $record,
        public readonly bool $isPaused,
        public readonly Option $label = new None(),
    ) {}
}
