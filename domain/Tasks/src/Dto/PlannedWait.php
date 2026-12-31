<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * One wait that was checked and is about to be kept.
 */
final class PlannedWait extends JournalDto
{
    /**
     * @param  string  $type
     * @param  string  $subjectId
     * @param  Option<string>  $value
     * @param  Option<CarbonImmutable>  $opensAt
     * @param  bool  $needsUser
     * @param  Option<string>  $inboxId  the chat the record stands in
     */
    public function __construct(
        public readonly string $type,
        public readonly string $subjectId,
        public readonly Option $value = new None(),
        public readonly Option $opensAt = new None(),
        public readonly bool $needsUser = false,
        public readonly Option $inboxId = new None(),
    ) {}
}
