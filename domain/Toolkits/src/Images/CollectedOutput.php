<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

/**
 * Collects what a build prints while it runs, its end only, so one that prints without end fills nothing.
 */
final class CollectedOutput
{
    /**
     * The byte limit.
     */
    private const int BYTE_LIMIT = 64 * 1024;

    /**
     * @var list<string>
     */
    private array $pieces = [];

    /**
     * Takes the next piece.
     */
    public function add(string $piece): void
    {
        $this->pieces[] = $piece;

        $this->pieces = [
            substr($this->text(), -self::BYTE_LIMIT),
        ];
    }

    /**
     * The end of everything printed so far.
     */
    public function text(): string
    {
        return implode($this->pieces);
    }
}
