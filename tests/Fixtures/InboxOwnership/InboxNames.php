<?php

declare(strict_types=1);

namespace Tests\Fixtures\InboxOwnership;

final class InboxNames
{
    public const string PERSONAL_PREFIX = 'personal:';

    public function defaultInboxId(): string
    {
        return 'inbox';
    }

    public function label(): string
    {
        return 'Messages';
    }
}
