<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Data\TerminalSelectorData;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Enums\ElementType;

/**
 * @deprecated
 */
final readonly class ConsoleOutput implements DockElement
{
    public const int LINE_LIMIT = 100;

    public const int LINE_CHARACTER_LIMIT = 500;

    public ConsoleStream $stream;

    public function __construct(
        public string $key,
        public TerminalSelectorData $selector,
        public DockDestination|null $open = null,
    ) {
        ElementKey::assertGiven($key, ElementType::ConsoleOutput);

        $this->stream = self::streamOf($selector);
    }

    private static function streamOf(TerminalSelectorData $selector): ConsoleStream
    {
        if ($selector->stream === null) {
            return ConsoleStream::Combined;
        }

        return ConsoleStream::of($selector->stream);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::ConsoleOutput;
    }

    public function children(): array
    {
        return [];
    }
}
