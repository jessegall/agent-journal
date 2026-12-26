<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Shell\Contracts;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Models\LearnedClassification;
use Override;

/**
 * Looks a command up by the shape it has now, the same one an answer is kept under, and in the rules.
 */
final readonly class KnownCommandReader implements Contracts\KnownCommandReader
{
    public function __construct(
        private ShellLineReader $reader,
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

        $line = $this->reader->read($command);

        return $line->segments !== [] && $line->isKnown;
    }
}
