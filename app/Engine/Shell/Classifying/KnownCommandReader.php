<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Models\LearnedClassification;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Override;

/**
 * Looks a command up by the shape it has now, the same one an answer is kept under, and in the rules.
 */
final readonly class KnownCommandReader implements Contracts\KnownCommandReader
{
    public function __construct(
        private ShellLineReader $reader,
        private CommandClassifier $classifier,
        private SegmentShape $shapes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isKnown(string $command): bool
    {
        $shape = $this->shapes->ofCommand($command);

        if (LearnedClassification::query()->forShape($shape)->exists()) {
            return true;
        }

        $line = $this->reader->read($command, ShellDialect::Bash);

        return $line->segments !== [] && $this->classifier->classify($line)->isKnown();
    }
}
