<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Accounts\Contracts\ActiveAccountReader;
use App\Accounts\ExclusiveAccountStart;
use App\Values\ChosenAccount;
use App\Values\MachineLogin;
use App\Values\PinnedDriver;
use App\Values\SelectedAccount;

/**
 * The login a start runs on, decided where its host is known: a driver that runs from the machine itself signs in
 * with that machine's own login and needs no saved account; any other start runs on the chosen or active saved
 * account, which must be signed in and free to share.
 */
final readonly class StartLogins
{
    public function __construct(
        private ActiveAccountReader $accounts,
        private ExclusiveAccountStart $accountSharing,
    ) {}

    public function forStart(
        MachineLogin|null $machineLogin,
        PinnedDriver $pinned,
        string $driver,
        ChosenAccount|null $chosen,
    ): SelectedAccount|MachineLogin {
        if ($machineLogin !== null) {
            return $machineLogin;
        }

        $account = $chosen === null
            ? $this->accounts->forStart($driver)
            : $this->accounts->chosenForStart($driver, $chosen);

        $this->accountSharing->assertCanStart($pinned, $account);

        return $account;
    }
}
