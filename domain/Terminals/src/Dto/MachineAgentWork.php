<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Terminals\Data\TerminalAgentStartData;

/**
 * The run and commit for which a connected machine will prepare a copy.
 */
final class MachineAgentWork extends JournalDto
{
    /**
     * @param  string  $runId
     * @param  string  $sourceRunId
     * @param  TerminalAgentStartData  $start
     * @param  string  $outboundBundleId
     * @param  string  $returnBundleId
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $sourceRunId,
        public readonly TerminalAgentStartData $start,
        public readonly string $outboundBundleId,
        public readonly string $returnBundleId,
        public readonly Option $commit,
    ) {}
}
