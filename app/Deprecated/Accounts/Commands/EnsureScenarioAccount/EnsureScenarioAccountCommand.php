<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\EnsureScenarioAccount;

use App\Deprecated\Accounts\AccountCommand;

/**
 * A local app gets the Scenario replay account, signed in, so it can always be chosen for testing: run as the journal
 * by the local seeder, it starts the scenario sign-in and pastes its word, and does nothing when the account exists.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class EnsureScenarioAccountCommand extends AccountCommand
{
}
