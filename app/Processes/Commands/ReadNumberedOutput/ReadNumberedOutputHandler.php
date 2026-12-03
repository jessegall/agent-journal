<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Data\NumberedOutputRead;
use App\Processes\Data\OutputTail;
use App\Processes\Dtos\PartSummary;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputSummaries;
use App\Processes\ProcessOutputAccess;
use App\Processes\Run\PartResult;

/**
 * Reads a numbered output for its agent: the run's summary, which records every part's envelope as read, and the
 * last lines of one stream of the part that started last.
 */
final readonly class ReadNumberedOutputHandler implements CommandHandler
{
    public function __construct(
        private ProcessOutputAccess $outputs,
        private OutputSummaries $summaries,
        private CommandBus $commands,
    ) {}

    /**
     * @throws OutputNumberUnknown
     */
    public function handle(ReadNumberedOutputCommand $command): NumberedOutputRead
    {
        $run = $this->outputs->runOf($command->number);

        // A run that ran no part has no newest node: its read is the explicit empty one, still told to its agent.
        $tail = $this->tail($run, $command);

        $summaryParts = $this->summaries->of($run)->parts;

        $parts = array_map(
            fn (PartSummary $part) => $this->describe($part),
            $summaryParts,
        );

        return new NumberedOutputRead($run->id, $parts, $tail);
    }

    private function describe(PartSummary $part): string
    {
        $code = $part->code === null ? '' : " with code {$part->code}";
        $result = PartResult::fromAnswer($part->partSummary)->describe();

        return "{$part->operation} {$part->end}{$code}".($result === '' ? '' : ": {$result}");
    }

    private function tailOf(ProcessRun $run, ReadNumberedOutputCommand $command): OutputTail
    {
        $newestNode = PartRun::resolveNewestNodeOf($run->id);

        return $this->commands->run(
            new ReadOutputTailCommand($run->id, $newestNode, $command->stream, $command->lines),
        );
    }

    private function tail(ProcessRun $run, ReadNumberedOutputCommand $command): OutputTail
    {
        if (PartRun::hasAnyOf($run->id)) {
            return $this->tailOf($run, $command);
        }

        return OutputTail::ofNoPart($command->stream);
    }
}
