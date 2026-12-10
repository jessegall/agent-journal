<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * A few messages of a conversation the viewer may read, in order, with the page that opens it.
 *
 * @deprecated
 */
final readonly class MessagesExcerpt implements DockElement
{
    public const int MESSAGE_LIMIT = 5;

    public string $key;

    /**
     * @var list<ExcerptMessage>
     */
    public array $messages;

    /**
     * @param  list<ExcerptMessage>  $messages
     */
    public function __construct(string $key, array $messages, public DockDestination|null $open = null)
    {
        ElementKey::assertGiven($key, ElementType::MessagesExcerpt);

        if ($this->exceedsMessageLimit($messages)) {
            throw DockCardInvalid::tooMuchText($key, self::MESSAGE_LIMIT);
        }

        $this->key = $key;
        $this->messages = $messages;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::MessagesExcerpt;
    }

    public function children(): array
    {
        return [];
    }

    /** @param  array<array-key, mixed>  $messages */
    private function exceedsMessageLimit(array $messages): bool
    {
        return count($messages) > self::MESSAGE_LIMIT;
    }
}
