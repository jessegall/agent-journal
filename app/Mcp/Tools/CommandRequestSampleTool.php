<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Shell\Commands\StartSample\StartSampleCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * Runs the one evidence sample a held command request waits on, under the permit the owner's approval gave.
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[Dispatches(StartSampleCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
#[Description('Run the evidence sample a held command request waits on, under the permit its approval gave.')]
final class CommandRequestSampleTool extends JournalWriteTool
{
    public const string NAME = 'command_requests_sample';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'request' => $this->recordIdArgument($schema),
            'permit' => $schema->string()->max(64)->required(),
        ];
    }

    protected function command(ToolArguments $arguments): StartSampleCommand
    {
        $commandRequestId = $arguments->ulid('request');
        $permitId = $arguments->text('permit');
        $requestKey = $arguments->text('request_key');

        return new StartSampleCommand(
            $commandRequestId,
            $permitId,
            $requestKey,
        );
    }

    protected function present(mixed $reply): ToolResult
    {
        return ToolResult::succeeded(['run_id' => $reply]);
    }
}
