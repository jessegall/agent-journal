<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use App\Processes\Enums\DisclosureStatus;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * An expandable heading over a body, shut or open at first; the user's own fold wins over later refreshes.
 */
final readonly class CollapsibleCardSection implements DockElement
{
    public function __construct(
        public string $key,
        public string $title,
        public DisclosureStatus $initial,
        public DockElement $body,
    ) {
        ElementKey::assertGiven($key, ElementType::Disclosure);

        if (trim($title) === '' || ($body->type()->isContainer() && $body->children() === [])) {
            throw DockCardInvalid::emptyDisclosure($key);
        }
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::Disclosure;
    }

    public function children(): array
    {
        return [$this->body];
    }
}
