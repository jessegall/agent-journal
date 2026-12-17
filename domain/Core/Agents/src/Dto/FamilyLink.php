<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Data\AssignmentData;
use Domain\Core\Agents\Enums\SubagentType;
use PhpOption\None;
use PhpOption\Option;

/**
 * How a subagent belongs to its parent: how it was started, the subject it was started in, and the key of a native child.
 */
final class FamilyLink extends JournalDto
{
    /**
     * @param  SubagentType  $type
     * @param  string  $originSubject
     * @param  Option<string>  $nativeKey
     */
    private function __construct(
        public readonly SubagentType $type,
        public readonly string $originSubject,
        public readonly Option $nativeKey,
    ) {}

    /**
     * The link of a journal subagent, kept in the subject the parent asked in.
     */
    public static function journal(AssignmentData $job): self
    {
        return new self(SubagentType::Journal, $job->receipt->subject, None::create());
    }
}
