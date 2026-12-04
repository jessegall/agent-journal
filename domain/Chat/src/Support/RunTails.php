<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Processes\Contracts\StoredOutput;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Data\TerminalOutputData;

/**
 * The last lines a run printed, read from its last part's standard output; a run with no part printed nothing.
 */
final readonly class RunTails
{
    public function __construct(private StoredOutput $output) {}

    public function of(ProcessRun $run, int $lineLimit): TerminalOutputData
    {
        $last = $run->parts->sortBy(['syntax_node', 'attempt'])->last();

        if ($last === null) {
            return new TerminalOutputData($run->id, [], false);
        }

        $tail = $this->output->tail($last, OutputStream::Stdout, $lineLimit);
        $lines = $this->linesOf($tail['text']);

        return new TerminalOutputData($run->id, $lines, $tail['before'] > 0);
    }

    /**
     * @return list<string>
     */
    private function linesOf(string $text): array
    {
        if ($text === '') {
            return [];
        }

        return explode("\n", $text);
    }
}
