<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Deprecated\Http\Navigation\Contracts\MenuRecord;

/**
 * The chat message a context menu opens on, by its source message's id.
 *
 * @deprecated
 */
final readonly class ChatMenuSubject implements MenuRecord
{
    public function __construct(public string $messageId) {}

    public function routeValue(): string
    {
        return $this->messageId;
    }
}
