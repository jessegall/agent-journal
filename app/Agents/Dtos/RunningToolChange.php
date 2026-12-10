<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Enums\RunningToolStep;
use LogicException;
use Spatie\LaravelData\Dto;

/**
 * A change to the agent's running tool call: one starts under its line, the running one finishes, or none is named.
 *
 * @deprecated
 */
final class RunningToolChange extends Dto
{
    private function __construct(
        public readonly RunningToolStep $step,
        public readonly ToolLine|null $line = null,
    ) {}

    /**
     * A tool call the agent's hooks let run, named by the line.
     */
    public static function start(ToolLine $line): self
    {
        return new self(RunningToolStep::Start, $line);
    }

    /**
     * The running tool call finished; its line stays a while.
     */
    public static function finish(): self
    {
        return new self(RunningToolStep::Finish);
    }

    /**
     * A new turn or context began, so no tool call is named.
     */
    public static function clear(): self
    {
        return new self(RunningToolStep::Clear);
    }

    /**
     * The line of the tool call that starts; only a start has one.
     */
    public function startedLine(): ToolLine
    {
        return $this->line ?? throw new LogicException('Only a starting tool call has a line.');
    }
}
