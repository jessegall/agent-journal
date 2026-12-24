<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;

/**
 * The shell lines of which it is proven that they only read.
 */
final readonly class ReadOnlyLines
{
    public function __construct(private CommandClassifier $classifier) {}

    /**
     * Whether the whole line is proven to only read.
     */
    public function includes(ShellLine $line): bool
    {
        return $line->outcome->is(LineOutcome::Complete) && $this->classifier->classify($line)->isReadOnly();
    }
}
