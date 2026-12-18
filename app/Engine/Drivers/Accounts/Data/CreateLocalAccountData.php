<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * What a local account is made with: the program the user's own machine runs.
 */
final class CreateLocalAccountData extends JournalData
{
    public function __construct(
        public readonly AccountProvider $provider,
    ) {}

    /**
     * The value with only its provider given.
     */
    public static function fromClaudeAccountProvider(ClaudeAccountProvider $provider): self
    {
        return self::from(['provider' => $provider]);
    }
}
