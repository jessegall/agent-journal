<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;

/**
 * What a subagent did: the tools it used and the files it changed, the newest first.
 */
final class SubagentActivity extends JournalDto
{
    /**
     * @param  list<DriverRunToolCall>  $toolCalls
     * @param  list<DriverRunFileChangeResource>  $fileChanges
     */
    public function __construct(
        public readonly array $toolCalls,
        public readonly array $fileChanges,
    ) {}
}
