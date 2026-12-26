<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Shell\Contracts;
use App\Engine\Shell\Lines\Data\WrapQuestionData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Dto\WrappedLine;
use Override;

/**
 * Has Rust put the shell executor in front of the commands of a shell line.
 */
final readonly class LineWrapper implements Contracts\LineWrapper
{
    public function __construct(private HookProgram $program) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wrap(ShellLine $line, bool $fillsSecrets = true, bool $marksLine = false): WrappedLine
    {
        $question = WrapQuestionData::from([
            'command' => $line->source,
            'fillsSecrets' => $fillsSecrets,
            'marksLine' => $marksLine,
        ]);

        return $this->program->wrap($question);
    }
}
