<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Syntax\TreeDraft;
use App\Deprecated\Processes\Grammar\Unparsed\PipedCommandList;
use App\Deprecated\Shell\Enums\NodeType;

/**
 * One command stands alone; several become a Pipeline node over all of them, and a ! before them a Negation over that.
 *
 * @deprecated
 */
final readonly class AddPipedCommandsNode implements Pipe
{
    public function handle(PipedCommandList $commands): NodeRead
    {
        $draft = $commands->draft();
        $pipeline = $this->pipelineOf($draft, $commands->commands);
        $negationStart = $commands->start->negationStart;

        if ($negationStart === null) {
            return new NodeRead($pipeline);
        }

        return $this->negatedPipeline($draft, $pipeline, $negationStart);
    }

    /**
     * @param  non-empty-list<int>  $commands
     */
    private function pipelineOf(TreeDraft $draft, array $commands): int
    {
        if ($this->hasSingleCommand($commands)) {
            return $commands[0];
        }

        return $draft->addAround(NodeType::Pipeline, $commands);
    }

    private function negatedPipeline(TreeDraft $draft, int $pipeline, int $negationStart): NodeRead
    {
        $range = new SourceRange($negationStart, $draft->range($pipeline)->end);
        $negation = $draft->add(NodeType::Negation, $range);
        $draft->adopt($negation, $pipeline);

        return new NodeRead($negation);
    }

    /** @param  array<array-key, mixed>  $commands */
    private function hasSingleCommand(array $commands): bool
    {
        return count($commands) === 1;
    }
}
