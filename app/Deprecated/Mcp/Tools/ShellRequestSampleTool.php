<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Shell\Commands\StartSample\StartSampleCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * Runs the one evidence sample a held command request waits on, under the permit the owner's approval gave.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(StartSampleCommand::class)]
#[Description('Run the evidence sample a held command request waits on, under the permit its approval gave.')]
final class ShellRequestSampleTool extends JournalWriteTool
{
    public const string NAME = 'shell_requests_sample';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'request' => $this->recordIdArgument($schema),
            'permit' => $schema->string()->max(64)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): StartSampleCommand
    {
        $shellRequestId = $arguments->ulid('request');
        $permitId = $arguments->text('permit');
        $requestKey = $arguments->text('request_key');

        return new StartSampleCommand(
            $shellRequestId,
            $permitId,
            $requestKey,
        );
    }

    /**
     * @param  Option<RecordIdentity>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $run = $replied->get();

        return ToolResult::succeeded(['run_id' => $run->id]);
    }
}
