<?php

declare(strict_types=1);

namespace App\Inboxes\Dtos\Support;

/**
 * The inbox a caller asks for, by the name bound to it.
 */
final readonly class InboxNameSelection
{
    public function __construct(public string $name) {}
}
