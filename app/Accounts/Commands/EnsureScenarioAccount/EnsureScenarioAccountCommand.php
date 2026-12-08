<?php

declare(strict_types=1);

namespace App\Accounts\Commands\EnsureScenarioAccount;

use App\Accounts\AccountCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * A local app gets the Scenario replay account, signed in, so it can always be chosen for testing: run as the journal
 * by the local seeder, it starts the scenario sign-in and pastes its word, and does nothing when the account exists.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(EnsureScenarioAccountHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'scenario account')]
final readonly class EnsureScenarioAccountCommand extends AccountCommand {}
