<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\TaskWaitContract;

/**
 * One wait of a task.
 */
final class TaskWaitRecord extends JournalDto implements TaskWaitContract
{
    /**
     * @param  string  $type
     * @param  bool  $isMet
     * @param  bool  $needsUser
     * @param  Option<string>  $recordId
     * @param  Option<string>  $until
     */
    public function __construct(
        public readonly string $type,
        public readonly bool $isMet,
        public readonly bool $needsUser,
        public readonly Option $recordId = new None(),
        public readonly Option $until = new None(),
    ) {}
}
