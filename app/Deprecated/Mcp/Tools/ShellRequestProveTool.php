<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * Proves a held command request's reader against its sample runs, so the owner can approve the declaration.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(ProveReaderCommand::class)]
#[Description(
    "Prove a held command request's reader revision against its runs: your own runs of the command, or samples the "
    .'owner allowed. A reader of a command already allowed is approved by its proof; one of a new command waits for the owner.',
)]
final class ShellRequestProveTool extends JournalWriteTool
{
    public const string NAME = 'shell_requests_prove';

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

    protected function command(ToolArgumentSet $arguments): ProveReaderCommand
    {
        $requestId = $arguments->ulid('request');
        $readerRevisionId = $arguments->text('reader_revision');
        $runIds = $arguments->ulids('runs');

        return new ProveReaderCommand(
            $requestId,
            $readerRevisionId,
            $runIds,
        );
    }

    /**
     * @param  Option<RecordIdentity>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $proof = $replied->get();

        return ToolResult::succeeded(['proof_id' => $proof->id]);
    }
}
