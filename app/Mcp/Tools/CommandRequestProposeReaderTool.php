<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Shell\Data\ReaderDefinition;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * command_requests_propose_reader: a draft reader of a held command request's output, which the agent then proves on
 * its own runs of the command with command_requests_prove.
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[Dispatches(ProposeReaderCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
#[Description(
    'Propose a reader of a held command request\'s output: the request, the revision of the declaration it reads, and the reader definition, {"rules": [{"role": "...", "pattern": "..."}], "failure_field": "..."}. Prove it next with command_requests_prove on your own runs of the command.',
)]
final class CommandRequestProposeReaderTool extends JournalWriteTool
{
    public const string NAME = 'command_requests_propose_reader';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'request' => $this->recordIdArgument($schema),
            'declaration_revision' => $schema->integer()->min(1)->required(),
            'definition' => $schema->object()->required(),
        ];
    }

    protected function command(ToolArguments $arguments): ProposeReaderCommand
    {
        $commandRequestId = $arguments->ulid('request');
        $declarationRevision = $arguments->positiveInteger('declaration_revision');
        $definition = $arguments->data('definition', ReaderDefinition::class);

        return new ProposeReaderCommand(
            $commandRequestId,
            $declarationRevision,
            $definition,
        );
    }

    protected function present(mixed $reply): ToolResult
    {
        return ToolResult::succeeded(['reader_revision' => $reply, 'state' => 'draft']);
    }
}
