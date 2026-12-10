<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Unparsed;

use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Concerns\UsesGrammarContext;
use App\Deprecated\Shell\Enums\WordRole;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * One word of a simple command, read in order: it may start an array assignment, name an assignment or be an argument.
 *
 * @deprecated
 */
final readonly class UnparsedWord
{
    use UsesGrammarContext;

    /**
     * @param  bool  $isBeforeArguments  whether no argument came before it, so it may still be an assignment
     */
    private function __construct(
        public GrammarContext $context,
        public Word $word,
        public int $command,
        public int $depth,
        public bool $isBeforeArguments,
        public WordRole $role,
    ) {}

    public static function of(
        GrammarContext $context,
        Word $word,
        int $command,
        int $depth,
        bool $isBeforeArguments,
    ): self {
        return new self($context, $word, $command, $depth, $isBeforeArguments, WordRole::Unread);
    }

    public function withRole(WordRole $role): self
    {
        return clone ($this, ['role' => $role]);
    }

    public function end(): int
    {
        return $this->word->range->end;
    }

    public function isArrayAssignment(): bool
    {
        return $this->role === WordRole::ArrayAssignment;
    }

    public function canContainSubstitution(): bool
    {
        if ($this->isArrayAssignment()) {
            return false;
        }

        foreach ($this->word->segments as $segment) {
            if ($segment->canContainSubstitution()) {
                return true;
            }
        }

        return false;
    }

    /**
     * The word whose substitutions are read as children of its command.
     */
    public function substitutions(): UnparsedSubstitutionWord
    {
        return new UnparsedSubstitutionWord($this->context, $this->word, $this->command, $this->depth);
    }
}
