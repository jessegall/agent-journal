<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax\CommandReaders;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\CommandReader;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Syntax\UnsupportedConstructRefusal;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Shell\Enums\UnsupportedKeyword;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * if, for, while, case and the like: a construct that is not supported, skipped up to its closing keyword as one
 * Unsupported node.
 *
 * @deprecated
 */
final readonly class UnsupportedKeywordReader implements CommandReader, Pipe
{
    public function __construct(private UnsupportedConstructRefusal $unsupported) {}

    public static function reads(TokenCursor $cursor): bool
    {
        return UnsupportedKeyword::startsAt($cursor);
    }

    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCommand $toParse): NodeRead
    {
        $keyword = UnsupportedKeyword::at($toParse->cursor());
        $reason = AgentText::of('core.shell.construct_unsupported', ['construct' => $keyword->value]);

        return new NodeRead($this->unsupported->skip($toParse->context, $reason, $keyword->closingKeyword()));
    }
}
