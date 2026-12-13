<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Enums\UnsupportedConstructType;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Nodes\UnsupportedConstructNode;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;
use App\Engine\Shell\Parsing\Grammar\SimpleCommandDraft;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use Override;

/**
 * Parses a simple command: assignments, the program, its arguments and redirects in any order, and the command lists
 * its substitutions run.
 */
final readonly class SimpleCommandParser implements CommandTypeParser
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->isAtArgument() || $cursor->isAtRedirect();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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

        return UnsupportedConstructNode::from(['type' => UnsupportedConstructType::Function, 'span' => $span]);
    }
}
