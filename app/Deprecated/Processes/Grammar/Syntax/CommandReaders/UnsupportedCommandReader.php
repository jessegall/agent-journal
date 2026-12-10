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

/**
 * A reader of a kind of command that is not supported: the command is skipped as one Unsupported node with the
 * reason its kind gives.
 *
 * @deprecated
 */
abstract readonly class UnsupportedCommandReader implements CommandReader, Pipe
{
    /**
     * Takes the list of shell constructs the parser skips.
     */
    public function __construct(private UnsupportedConstructRefusal $unsupported) {}

    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCommand $toParse): NodeRead
    {
        return new NodeRead($this->unsupported->skip($toParse->context, $this->reason()));
    }

    /**
     * Why the parser does not read this construct, as the agent is told.
     */
    abstract protected function reason(): AgentText;
}
