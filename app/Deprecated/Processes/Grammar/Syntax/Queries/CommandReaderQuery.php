<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax\Queries;

use App\Deprecated\Bus\Contracts\CommandReader;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Pipelines\ReadKeywordFunctionPipeline;
use App\Deprecated\Processes\Grammar\Pipelines\ReadNamedFunctionPipeline;
use App\Deprecated\Processes\Grammar\Pipelines\ReadOptionStatementPipeline;
use App\Deprecated\Processes\Grammar\Pipelines\ReadSimpleCommandPipeline;
use App\Deprecated\Processes\Grammar\Syntax\CommandReaders\ArithmeticCommandReader;
use App\Deprecated\Processes\Grammar\Syntax\CommandReaders\ArrayAssignmentReader;
use App\Deprecated\Processes\Grammar\Syntax\CommandReaders\CompoundCommandReader;
use App\Deprecated\Processes\Grammar\Syntax\CommandReaders\ReservedWordReader;
use App\Deprecated\Processes\Grammar\Syntax\CommandReaders\UnsupportedKeywordReader;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * Picks the reader for the command at the cursor: the first whose kind it is, and a simple command when none is.
 *
 * @deprecated
 */
final class CommandReaderQuery
{
    private const array READERS = [
        CompoundCommandReader::class,
        ReservedWordReader::class,
        ReadKeywordFunctionPipeline::class,
        ArithmeticCommandReader::class,
        ReadOptionStatementPipeline::class,
        UnsupportedKeywordReader::class,
        ArrayAssignmentReader::class,
        ReadNamedFunctionPipeline::class,
    ];

    /**
     * @return class-string<CommandReader>
     *
     * @throws ShellGrammarStopped
     */
    public static function readerAt(TokenCursor $cursor): string
    {
        foreach (self::READERS as $reader) {
            if ($reader::reads($cursor)) {
                return $reader;
            }
        }

        return ReadSimpleCommandPipeline::class;
    }
}
