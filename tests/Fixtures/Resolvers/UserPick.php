<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

/**
 * The user an entry picks, as a command would carry it.
 */
final readonly class UserPick
{
    public function __construct(public string $userId) {}
}
