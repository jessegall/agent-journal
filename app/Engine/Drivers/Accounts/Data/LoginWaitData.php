<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginWait;
use App\Engine\Options\Option;

/**
 * What a starting login waits for now; none once it goes on.
 */
final class LoginWaitData extends CommandData
{
    /**
     * @param  Option<AccountLoginWait>  $waitsFor
     */
    public function __construct(
        public readonly Option $waitsFor,
    ) {}
}
