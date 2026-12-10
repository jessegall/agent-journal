<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Deprecated\Shell\Data\ReaderDefinition;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * shell_requests_propose_reader: a draft reader of a held command request's output, which the agent then proves on
 * its own runs of the command with shell_requests_prove.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(ProposeReaderCommand::class)]
#[Description(
    'Propose a reader of a held command request\'s output: the request, the revision of the declaration it reads, and the reader definition, {"rules": [{"role": "...", "pattern": "..."}], "failure_field": "..."}. Prove it next with shell_requests_prove on your own runs of the command.',
)]
final class ShellRequestProposeReaderTool extends JournalWriteTool
{
    public const string NAME = 'shell_requests_propose_reader';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'request' => $this->recordIdArgument($schema),
            'declaration_revision' => $schema->integer()->min(1)->required(),
            'definition' => $schema->object()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): ProposeReaderCommand
    {
        $shellRequestId = $arguments->ulid('request');
        $declarationRevision = $arguments->positiveInteger('declaration_revision');
        $definition = $arguments->data('definition', ReaderDefinition::class);

        return new ProposeReaderCommand(
            $shellRequestId,
            declarationRevision: $declarationRevision,
            definition: $definition,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $reply = $replied->get();

        return ToolResult::succeeded(['reader_revision' => $reply, 'state' => 'draft']);
    }
}
