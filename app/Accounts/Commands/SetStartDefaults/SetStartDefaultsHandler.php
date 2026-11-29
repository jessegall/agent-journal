<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Accounts\Commands\SwitchAccount\SwitchAccountCommand;
use App\Accounts\Exceptions\StartChoiceRefused;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Bus\AdvisoryLock;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use App\Values\DriverFamily;
use Generator;

/**
 * Keeps the account's model and effort for new agents, offered by its driver, and makes it the one account new agents
 * start on when asked: under one lock, so exactly one account holds that, and its driver's active account follows.
 */
#[AtomicChildren('The driver\'s active account follows the start default in the same commit, so the two never disagree.')]
final readonly class SetStartDefaultsHandler implements CommandHandler
{
    private const string DEFAULT_LOCK = 'accounts.start-default';

    public function __construct(private DriverCatalogue $drivers, private AdvisoryLock $lock) {}

    /**
     * @return Generator<int, SwitchAccountCommand, mixed, null>
     *
     * @throws StartChoiceRefused when the driver offers no such model or effort
     */
    public function handle(SetStartDefaultsCommand $command): Generator
    {
        $account = Account::findLockedForChange($command->accountId);
        $this->assertOffered($this->drivers->family($account->account_protocol), $command);
        $account->chooseForStarts($command->model, $command->effort);

        if ($command->isDefault && ! $account->is_start_default) {
            $this->lock->lock(self::DEFAULT_LOCK, fn () => $this->moveDefaultTo($account));

            yield new SwitchAccountCommand($account->id);
        }

        return null;
    }

    private function moveDefaultTo(Account $account): void
    {
        $current = Account::findStartDefaultLocked();

        if ($current !== null) {
            $current->stopBeingStartDefault();
        }

        $account->becomeStartDefault();
    }

    /**
     * @throws StartChoiceRefused
     */
    private function assertOffered(DriverFamily $family, SetStartDefaultsCommand $command): void
    {
        if ($command->model !== null && ! in_array($command->model, $family->models, true)) {
            throw StartChoiceRefused::unknownModel($family->key, $command->model);
        }

        if ($command->effort !== null && ! in_array($command->effort, $family->effortChoices(), true)) {
            throw StartChoiceRefused::unknownEffort($family->key, $command->effort);
        }
    }
}
