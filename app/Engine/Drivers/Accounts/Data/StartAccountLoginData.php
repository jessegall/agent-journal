<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * A provider login to start: whose login it is, and the name the account takes once connected.
 */
final class StartAccountLoginData extends JournalData
{
    public function __construct(
        public readonly AccountProvider $provider,
    ) {}
}
