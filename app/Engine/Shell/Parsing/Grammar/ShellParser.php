<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar;

use App\Engine\Shell\Parsing\Dtos\Redirect;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Parsers\AndOrParser;
use App\Engine\Shell\Parsing\Grammar\Parsers\CommandListParser;
use App\Engine\Shell\Parsing\Grammar\Parsers\CommandParser;
use App\Engine\Shell\Parsing\Grammar\Parsers\PipelineParser;
use App\Engine\Shell\Parsing\Grammar\Parsers\RedirectParser;
use App\Engine\Shell\Parsing\Lexing\Dtos\LexedSource;

/**
 * Parses the tokens of a shell line into a tree by recursive descent. Each grammar rule is a parser of its own, and a
 * rule reaches the rules under it through the cursor the parse travels with.
 */
final readonly class ShellParser
{
    public function __construct(
        private CommandListParser $commandLists,
        private AndOrParser $andOrs,
        private PipelineParser $pipelines,
        private CommandParser $commands,
        private RedirectParser $redirects,
    ) {}

    /**
     * The tree of a whole lexed line, refusing the line when tokens are left after its command list.
     */
    public function parse(LexedSource $lexed): CommandListNode
    {
        return ParseCursor::of($lexed, $this)->wholeCommandList();
    }

    /**
     * The command list at the cursor.
     */
    public function commandList(ParseCursor $cursor): CommandListNode
    {
        return $this->commandLists->parse($cursor);
    }

    /**
     * The and-or chain at the cursor.
     */
    public function andOr(ParseCursor $cursor): Node
    {
        return $this->andOrs->parse($cursor);
    }

    /**
     * The pipeline at the cursor.
     */
    public function pipeline(ParseCursor $cursor): Node
    {
        return $this->pipelines->parse($cursor);
    }

    /**
     * The command at the cursor.
     */
    public function command(ParseCursor $cursor): Node
    {
        return $this->commands->parse($cursor);
    }

    /**
     * The redirect at the cursor.
     */
    public function redirect(ParseCursor $cursor): Redirect
    {
        return $this->redirects->parse($cursor);
    }
}
