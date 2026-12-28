<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\ChatMachineData;

/**
 * Knows the machines a user may start a chat on, and the account an agent works on there.
 */
interface ChatMachineSource
{
    /**
     * The machines of the viewer by their names, also those that take no chat now, with why.
     *
     * @return list<ChatMachineData>
     */
    public function offers(): array;

    /**
     * The account an agent of the user works on at one of their machines: the one chosen, or else the newest that signs in
     * there. Refused when the journal holds none.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @param  Option<string>  $chosen
     * @return string
     */
    public function accountFor(string $ownerId, AccountProvider $provider, Option $chosen = new None()): string;
}
