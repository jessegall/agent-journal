<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Processes\Commands\RetryProcessRun\RetryProcessRunCommand;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Projects\Contracts\CurrentProject;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * @deprecated
 */
#[IsDestructive(false)]
#[Name('processes_retry')]
#[DispatchesCommand(RetryProcessRunCommand::class)]
#[Description('Retry one of your lost process runs with its original command and a fresh request key.')]
final class RetryProcessTool extends JournalWriteTool
{
    public function __construct(private readonly CurrentProject $projects) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'run_id' => $this->recordIdArgument($schema),
            'command' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): RetryProcessRunCommand
    {
        $runId = $arguments->ulid('run_id');
        $line = $arguments->text('command');
        $requestKey = $arguments->text('request_key');

        $projectSelectionKey = $this->projects->selection()->key();

        return new RetryProcessRunCommand($runId, $line, $requestKey, $projectSelectionKey);
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        $outcome = $replied->get();

        if ($this->isProcessRefusalData($outcome)) {
            throw StartProcessRefused::refused($outcome->code, $outcome->message);
        }

        return ToolResult::succeeded(['run_id' => $outcome->id]);
    }

    /** @phpstan-assert-if-true ProcessRefusalData $outcome */
    private function isProcessRefusalData(mixed $outcome): bool
    {
        return $outcome instanceof ProcessRefusalData;
    }
}
