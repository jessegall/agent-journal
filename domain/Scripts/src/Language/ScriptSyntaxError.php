<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use RuntimeException;

/**
 * A mistake in a script: where it stands, its line and column from 1 and how many characters it takes, and what is wrong.
 */
final class ScriptSyntaxError extends RuntimeException
{
    /**
     * @param  int  $scriptLine
     * @param  int  $column
     * @param  int  $length
     * @param  string  $reason
     * @param  Option<ScriptFix>  $fix  the edit that puts it right; none when the writer must choose
     */
    private function __construct(
        public readonly int $scriptLine,
        public readonly int $column,
        public readonly int $length,
        public readonly string $reason,
        public readonly Option $fix = new None(),
    ) {
        parent::__construct(__('scripts.language.syntax_error', [
            'script_line' => $scriptLine,
            'reason' => $reason,
        ]));
    }

    /**
     * The mistake for the reason on a whole line.
     */
    public static function at(int $line, string $reason): self
    {
        return new self($line, 1, 0, $reason);
    }

    /**
     * The mistake for the reason at the position of what is wrong.
     */
    public static function atPosition(SourcePositionData $position, string $reason): self
    {
        return new self($position->line, $position->column, $position->length, $reason);
    }

    /**
     * The same mistake with the edit that puts it right.
     */
    public function withFix(ScriptFix $fix): self
    {
        return new self($this->scriptLine, $this->column, $this->length, $this->reason, new Some($fix));
    }
}
