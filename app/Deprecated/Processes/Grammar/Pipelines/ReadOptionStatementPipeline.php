<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\CommandReader;
use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\NoteOptionStatement;
use App\Deprecated\Processes\Grammar\Pipes\ParseOptionStatement;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * set, shopt, setopt or unsetopt: read as a simple command and marked not supported, since it changes how the shell
 * reads the lines after it.
 *
 * @implements PipelineDefinition<UnparsedCommand, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadOptionStatementPipeline implements CommandReader, PipelineDefinition
{
    private const array OPTION_STATEMENTS = [
        'set',
        'shopt',
        'setopt',
        'unsetopt',
    ];

    public string $input = UnparsedCommand::class;

    public string $output = NodeRead::class;

    public static function reads(TokenCursor $cursor): bool
    {
        return in_array($cursor->currentLiteral(), self::OPTION_STATEMENTS, true);
    }

    public function pipes(): array
    {
        return [
            NoteOptionStatement::class,
            ParseOptionStatement::class,
        ];
    }
}
