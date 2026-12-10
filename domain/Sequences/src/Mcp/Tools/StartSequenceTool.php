<?php

declare(strict_types=1);

namespace Domain\Sequences\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use App\Deprecated\Sessions\Contracts\CurrentSession;
use Domain\Sequences\Commands\StartSequence\StartSequenceCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('sequences_start')]
#[DispatchesCommand(StartSequenceCommand::class)]
#[Description('Start an assigned sequence run in your session.')]
final class StartSequenceTool extends JournalWriteTool
{
    public function __construct(private readonly CurrentSession $session) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'sequence_run_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): StartSequenceCommand
    {
        $sequenceRunId = $arguments->ulid('sequence_run_id');
        $sessionId = $this->session->sessionId();

        return new StartSequenceCommand($sequenceRunId, $sessionId);
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['started' => true]);
    }
}
