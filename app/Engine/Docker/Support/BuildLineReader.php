<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use App\Engine\Options\Option;
use Generator;
use Psr\Http\Message\StreamInterface;

/**
 * The lines of a build's answer as they arrive, each at most the bytes given; a line past that, or an answer that stops
 * inside a line, cuts the reading short.
 */
final class BuildLineReader
{
    /**
     * How many bytes are read from the answer at a time.
     */
    private const int CHUNK_BYTES = 8192;

    private bool $isCut = false;

    public function __construct(private readonly StreamInterface $body, private readonly int $lineBytesLimit) {}

    /**
     * Each line that is not empty, in the order the answer gave them.
     *
     * @return Generator<int, string>
     */
    public function read(): Generator
    {
        $pieces = [];

        while (! $this->body->eof()) {
            $pieces[] = $this->body->read(self::CHUNK_BYTES);

            $pending = implode($pieces);

            while (($end = strpos($pending, "\n")) !== false) {
                $line = trim(substr($pending, 0, $end));
                $pending = substr($pending, $end + 1);

                if (Option::fromText($line)->isDefined()) {
                    yield $line;
                }
            }

            $pieces = [$pending];

            if (strlen($pending) > $this->lineBytesLimit) {
                $this->isCut = true;

                return;
            }
        }

        $pending = implode($pieces);

        $this->isCut = Option::fromText(trim($pending))->isDefined() && ! json_validate(trim($pending));

        if (! $this->isCut && Option::fromText(trim($pending))->isDefined()) {
            yield trim($pending);
        }
    }

    /**
     * Whether the reading stopped at a line too long or at an answer that ended inside a line.
     */
    public function wasCut(): bool
    {
        return $this->isCut;
    }
}
