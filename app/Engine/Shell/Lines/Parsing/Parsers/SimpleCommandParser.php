<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Parsers;

use App\Engine\Shell\Lines\Enums\Operator;
use App\Engine\Shell\Lines\Enums\UnsupportedConstructType;
use App\Engine\Shell\Lines\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Lines\Parsing\Nodes\Node;
use App\Engine\Shell\Lines\Parsing\Nodes\UnsupportedConstructNode;
use App\Engine\Shell\Lines\Parsing\ParseCursor;
use App\Engine\Shell\Lines\Parsing\SimpleCommandDraft;
use App\Engine\Shell\Lines\SourceSpan;

/**
 * Parses a simple command: assignments, the program, its arguments and redirects in any order, and the command lists
 * its substitutions run.
 */
final readonly class SimpleCommandParser implements CommandTypeParser
{
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->isAtArgument() || $cursor->isAtRedirect();
    }

    public function parse(ParseCursor $cursor): Node
    {
        $draft = new SimpleCommandDraft($cursor->position());

        while ($this->starts($cursor)) {
            $this->readElement($cursor, $draft);

            if ($cursor->startsFunctionDefinition($draft)) {
                return $this->functionDefinition($cursor, $draft);
            }

            $cursor->refuseArrayAssignment($draft);
        }

        return $draft->command($cursor->substitutionsOf($draft));
    }

    /**
     * Reads the redirect or argument at the cursor into the draft.
     */
    private function readElement(ParseCursor $cursor, SimpleCommandDraft $draft): void
    {
        if ($cursor->isAtRedirect()) {
            $draft->addRedirect($cursor->redirect());

            return;
        }

        /**
         * @var ArgumentToken $token
         */
        $token = $cursor->next();
        $draft->addArgument($token->argument);
    }

    /**
     * Reads past a function definition, name ( ) body, which the journal does not split.
     */
    private function functionDefinition(ParseCursor $cursor, SimpleCommandDraft $draft): Node
    {
        $cursor->expect(Operator::OpenParenthesis);
        $cursor->expect(Operator::CloseParenthesis);
        $cursor->skipLineBreaks();
        $cursor->command();
        $span = new SourceSpan($draft->start(), $cursor->lastEnd());

        return new UnsupportedConstructNode(UnsupportedConstructType::Function, $span);
    }
}
