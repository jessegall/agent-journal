<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The run whose agent uses a tool, for the rules that differ from one run to the next.
 */
final readonly class ToolCaller
{
    /**
     * @param  bool  $isInTerminal  whether a user follows the agent in a terminal
     * @param  Option<string>  $runId  none while nothing names the run
     */
    public function __construct(public bool $isInTerminal = false, public Option $runId = new None()) {}

    /**
     * The run the call came from.
     */
    public static function ofCall(HookCall $call): self
    {
        return new self(runId: $call->runId);
    }

    /**
     * The run with the id, whose agent uses the tool itself.
     */
    public static function ofRun(string $runId, bool $isInTerminal = false): self
    {
        return new self($isInTerminal, new Some($runId));
    }

    /**
     * Whether it can be the given run: it is, or nothing names the run.
     */
    public function matchesRun(string $runId): bool
    {
        return $this->runId->map(static fn (string $callingId): bool => $callingId === $runId)->getOrElse(true);
    }
}
