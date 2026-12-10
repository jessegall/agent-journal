<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\SiblingRead;

use Spatie\LaravelData\Data;

/**
 * The members of a chat and how many messages each has not read.
 */
final class ChatMembersData extends Data
{
    /**
     * @param  list<string>  $names
     */
    public function __construct(
        public readonly array $names,
        public readonly int $unread,
    ) {}
}
