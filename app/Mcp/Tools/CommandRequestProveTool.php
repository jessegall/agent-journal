<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * Proves a held command request's reader against its sample runs, so the owner can approve the declaration.
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[Dispatches(ProveReaderCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
#[Description(
    "Prove a held command request's reader revision against its runs: your own runs of the command, or samples the "
    .'owner allowed. A reader of a command already allowed is approved by its proof; one of a new command waits for the owner.',
)]
final class CommandRequestProveTool extends JournalWriteTool
{
    public const string NAME = 'command_requests_prove';

    private const int RUN_LIMIT = 20;

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'request' => $this->recordIdArgument($schema),
            'reader_revision' => $schema->string()->max(64)->required(),
            'runs' => $schema->array()
                ->items($this->optionalRecordIdArgument($schema))
                ->min(1)
                ->max(self::RUN_LIMIT)
                ->required(),
        ];
    }

    protected function command(ToolArguments $arguments): ProveReaderCommand
    {
        $commandRequestId = $arguments->ulid('request');
        $readerRevisionId = $arguments->text('reader_revision');
        $runIds = $arguments->ulids('runs');

        return new ProveReaderCommand(
            $commandRequestId,
            $readerRevisionId,
            $runIds,
        );
    }

    protected function present(mixed $reply): ToolResult
    {
        return ToolResult::succeeded(['proof_id' => $reply]);
    }
}
