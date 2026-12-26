<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Enums\AgentStartType;

/**
 * How a child agent belongs to its parent: how it was started, the subject it was started in, and the key of a native
 * child.
 */
final class FamilyLink extends JournalDto
{
    /**
     * @param  AgentStartType  $type
     * @param  string  $originSubject
     * @param  Option<string>  $nativeKey
     */
    private function __construct(
        public readonly AgentStartType $type,
        public readonly string $originSubject,
        public readonly Option $nativeKey,
    ) {}

    /**
     * The link of a journal child agent, kept in the subject the parent made the request in.
     */
    public static function journal(AssignmentReceiptData $receipt): self
    {
        return new self(AgentStartType::Journal, $receipt->subject, None::create());
    }

    /**
     * The link of a native child, kept in the subject of the run it started in, with the key its driver reports it by.
     */
    public static function native(DriverRun $run, NativeSubagentData $report): self
    {
        return new self(AgentStartType::Native, $run->subject, Some::create($report->key));
    }
}
