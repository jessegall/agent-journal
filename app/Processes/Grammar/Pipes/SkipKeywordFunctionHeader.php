<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Data\AgentText;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Processes\Grammar\Unparsed\UnparsedFunction;
use App\Shell\Enums\TokenType;

/**
 * Steps past function name, or function name (), before a function body; arguments after the name make the line
 * invalid.
 */
final readonly class SkipKeywordFunctionHeader implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCommand $toParse): UnparsedFunction
    {
        $cursor = $toParse->cursor();
        $hasParentheses = $cursor->isNext(2, TokenType::OpenParen);
        $closesAtOnce = $cursor->isNext(3, TokenType::CloseParen);

        if ($hasParentheses && ! $closesAtOnce) {
            throw ShellGrammarStopped::invalid(AgentText::of('core.shell.function_arguments'), $cursor->position());
        }

        return UnparsedFunction::afterHeader($toParse, $hasParentheses ? 4 : 2);
    }
}
