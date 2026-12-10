<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedFunction;
use App\Deprecated\Shell\Enums\TokenType;

/**
 * Steps past function name, or function name (), before a function body; arguments after the name make the line
 * invalid.
 *
 * @deprecated
 */
final readonly class SkipKeywordFunctionHeader implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCommand $toParse): UnparsedFunction
    {
        $cursor = $toParse->cursor();
        $hasParentheses = $cursor->isNext(2, TokenType::OpenParenthesis);
        $closesAtOnce = $cursor->isNext(3, TokenType::CloseParenthesis);

        if ($this->hasUnclosedFunctionHeader($hasParentheses, $closesAtOnce)) {
            throw $cursor->stoppedWith(AgentText::of('core.shell.function_arguments'));
        }

        return UnparsedFunction::afterHeader($toParse, $hasParentheses ? 4 : 2);
    }

    private function hasUnclosedFunctionHeader(bool $hasParentheses, bool $closesAtOnce): bool
    {
        return $hasParentheses && ! $closesAtOnce;
    }
}
