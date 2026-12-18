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

    /**
     * What was read of a line that has not ended yet.
     *
     * @var list<string>
     */
    private array $pieces = [];

    public function __construct(private readonly StreamInterface $body, private readonly int $lineBytesLimit) {}

    /**
     * Each line that is not empty, in the order the answer gave them.
     *
     * @return Generator<int, string>
     */
    public function read(): Generator
    {
        while (! $this->body->eof() && ! $this->isCut) {
            $this->pieces[] = $this->body->read(self::CHUNK_BYTES);

            yield from $this->finishedLines();
        }

        if (! $this->isCut) {
            yield from $this->lastLine();
        }
    }

    /**
     * Each line that ended in what was read, keeping what comes after the last one; cut when that is too long for a line.
     *
     * @return Generator<int, string>
     */
    private function finishedLines(): Generator
    {
        $lines = explode("\n", implode($this->pieces));
        $pending = array_pop($lines);

        foreach ($lines as $line) {
            yield from Option::fromValue(trim($line));
        }

        $this->pieces = [$pending];
        $this->isCut = strlen($pending) > $this->lineBytesLimit;
    }

    /**
     * The line the answer ended in without a line break; cut when it is no whole line.
     *
     * @return Generator<int, string>
     */
    private function lastLine(): Generator
    {
        foreach (Option::fromValue(trim(implode($this->pieces))) as $line) {
            $this->isCut = ! json_validate($line);

            if (! $this->isCut) {
                yield $line;
            }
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
