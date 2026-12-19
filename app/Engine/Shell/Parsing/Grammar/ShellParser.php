<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar;

use App\Engine\Shell\Parsing\Dto\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Grammar\Nodes\AndOrNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\CompoundNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Nodes\NodeSequence;
use App\Engine\Shell\Parsing\Grammar\Nodes\PipelineNode;
use App\Engine\Shell\Parsing\Grammar\Parsers\SimpleCommandParser;
use App\Engine\Shell\Parsing\Grammar\Parsers\UnsupportedConstructParser;
use App\Engine\Shell\Parsing\Lexing\Dto\LexedSource;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;

/**
 * Parses the tokens of a shell line into a tree by recursive descent: a method for each grammar rule, which reaches the
 * rules under it through the cursor the parse travels with.
 */
final readonly class ShellParser
{
    public function __construct(
        private UnsupportedConstructParser $unsupportedConstructs,
        private SimpleCommandParser $simpleCommands,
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
        $cursor->skipLineBreaks();

        $items = self::listItems($cursor);

        return new CommandListNode($items->withLastJoinFromOutside());
    }

    /**
     * The and-or chain at the cursor; a single pipeline is given as it is.
     */
    public function andOr(ParseCursor $cursor): Node
    {
        $items = $cursor->joined($cursor->pipeline(...), Operator::AndIf, Operator::OrIf);

        return AndOrNode::of($items);
    }

    /**
     * The pipeline at the cursor; a single command that is not negated is given as it is.
     */
    public function pipeline(ParseCursor $cursor): Node
    {
        $isNegated = $cursor->acceptKeyword('!')->isDefined();
        $items = $cursor->joined($cursor->command(...), Operator::Pipe, Operator::PipeWithErrors);

        return PipelineNode::of($items, $isNegated);
    }

    /**
     * The command at the cursor, refusing the line when no command starts there.
     */
    public function command(ParseCursor $cursor): Node
    {
        if ($cursor->isAt(Operator::OpenParenthesis)) {
            return self::subshell($cursor);
        }

        if ($cursor->isAtKeyword('{')) {
            return self::group($cursor);
        }

        foreach ([$this->unsupportedConstructs, $this->simpleCommands] as $typeParser) {
            if ($typeParser->starts($cursor)) {
                return $typeParser->parse($cursor);
            }
        }

        $cursor->refuse(__('core.engine.shell.parsing.grammar.parsers.command.parse.refuse'));
    }

    /**
     * The redirect at the cursor, refusing the line when it has no target.
     */
    public function redirect(ParseCursor $cursor): Redirect
    {
        /**
         * @var RedirectToken $operator
         */
        $operator = $cursor->next();

        if (! $cursor->isAtArgument()) {
            $cursor->refuse(__('core.engine.shell.parsing.grammar.parsers.redirect.parse.refuse'));
        }

        /**
         * @var ArgumentToken $target
         */
        $target = $cursor->next();

        return Redirect::of($operator, $target);
    }

    /**
     * The and-or chains of the list at the cursor, each with the separator after it.
     */
    private static function listItems(ParseCursor $cursor): NodeSequence
    {
        $nodes = [];
        $joins = [];

        while (! $cursor->isAtListEnd()) {
            $nodes[] = $cursor->andOr();

            $separator = $cursor->acceptJoin(Operator::Semicolon, Operator::Ampersand, Operator::Newline);

            $joins[] = $separator->getOrElse(Join::End);

            $cursor->skipLineBreaks();

            if ($separator->isEmpty()) {
                break;
            }
        }

        return new NodeSequence($nodes, $joins);
    }

    /**
     * The command list between parentheses at the cursor, with its redirects.
     */
    private static function subshell(ParseCursor $cursor): CompoundNode
    {
        $cursor->enter();

        $cursor->expect(Operator::OpenParenthesis);

        $body = $cursor->nonEmptyCommandList();

        $cursor->expect(Operator::CloseParenthesis);

        $cursor->leave();

        return new CompoundNode($body, true, $cursor->redirects());
    }

    /**
     * The command list between braces at the cursor, with its redirects.
     */
    private static function group(ParseCursor $cursor): CompoundNode
    {
        $cursor->enter();

        $cursor->expectKeyword('{');

        $body = $cursor->nonEmptyCommandList();

        $cursor->expectKeyword('}');

        $cursor->leave();

        return new CompoundNode($body, false, $cursor->redirects());
    }
}
