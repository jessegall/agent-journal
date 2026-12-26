<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use Override;

/**
 * Takes the shape of a command from how Rust reads it.
 */
final readonly class SegmentShape implements Contracts\SegmentShape
{
    /**
     * The start of a here document. The text of a command in it is not part of what the journal showed, and a command
     * without it cannot be read.
     */
    private const string HERE_DOCUMENT_START = '/(?<!<)<<-?\s*([\'"]?)\w+\1/';

    public function __construct(private ShellLineReader $reader) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ofCommand(string $command): string
    {
        $source = MatchRemover::remove(self::HERE_DOCUMENT_START, $command);

        return Option::fromArraysValue($this->reader->read($source)->segments, 0)
            ->flatMap(static fn (CommandSegment $segment): Option => $segment->shape)
            ->getOrElse($command);
    }
}
