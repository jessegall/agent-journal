<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use JsonSerializable;

/**
 * A page a card opens as the browser follows it: the declared page's key and the address it is served at.
 *
 * @deprecated
 */
final readonly class DockLink implements JsonSerializable
{
    public function __construct(public string $page, public string $href) {}

    public function jsonSerialize(): mixed
    {
        return [
            'page' => $this->page,
            'href' => $this->href,
        ];
    }
}
