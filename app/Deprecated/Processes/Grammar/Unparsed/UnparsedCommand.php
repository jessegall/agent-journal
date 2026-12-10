<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Unparsed;

use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Concerns\UsesGrammarContext;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCompound;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedRedirect;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedWord;

/**
 * A command to read at the cursor.
 *
 * @deprecated
 */
final readonly class UnparsedCommand
{
    use UsesGrammarContext;

    public function __construct(
        public GrammarContext $context,
        public int $depth,
    ) {}

    /**
     * The subshell or group that opens at the cursor.
     */
    public function compound(): UnparsedCompound
    {
        return UnparsedCompound::openingAt($this->context, $this->depth);
    }

    public function redirect(int $owner): UnparsedRedirect
    {
        return new UnparsedRedirect($this->context, $owner, $this->depth);
    }

    public function word(Word $word, int $command, bool $isBeforeArguments): UnparsedWord
    {
        return UnparsedWord::of($this->context, $word, $command, $this->depth, $isBeforeArguments);
    }
}
