<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetNewChatDefaults;

use App\Accounts\Commands\SwitchAccount\SwitchAccountCommand;
use App\Accounts\Exceptions\NewChatChoiceRefused;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Bus\AdvisoryLock;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use App\Values\DriverFamily;
use Generator;

/**
 * Keeps the account's model and effort for new chats, offered by its driver, and makes it the one account new chats
 * start on when asked: under one lock, so exactly one account holds that, and its driver's active account follows.
 */
#[AtomicChildren('The driver\'s active account follows the new-chat default in the same commit, so the two never disagree.')]
final readonly class SetNewChatDefaultsHandler implements CommandHandler
{
    private const string DEFAULT_LOCK = 'accounts.new-chat-default';

    public function __construct(private DriverCatalogue $drivers, private AdvisoryLock $lock) {}

    /**
     * @return Generator<int, SwitchAccountCommand, mixed, null>
     *
     * @throws NewChatChoiceRefused when the driver offers no such model or effort
     */
    public function handle(SetNewChatDefaultsCommand $command): Generator
    {
        $account = Account::findLockedForChange($command->accountId);
        $this->assertOffered($this->drivers->family($account->account_protocol), $command);
        $account->chooseForNewChats($command->model, $command->effort);

        if ($command->isDefault && ! $account->is_new_chat_default) {
            $this->lock->lock(self::DEFAULT_LOCK, fn () => $this->moveDefaultTo($account));

            yield new SwitchAccountCommand($account->id);
        }

        return null;
    }

    private function moveDefaultTo(Account $account): void
    {
        $current = Account::findNewChatDefaultLocked();

        if ($current !== null) {
            $current->stopBeingNewChatDefault();
        }

        $account->becomeNewChatDefault();
    }

    /**
     * @throws NewChatChoiceRefused
     */
    private function assertOffered(DriverFamily $family, SetNewChatDefaultsCommand $command): void
    {
        if ($command->model !== null && ! in_array($command->model, $family->models, true)) {
            throw NewChatChoiceRefused::unknownModel($family->key, $command->model);
        }

        if ($command->effort !== null && ! in_array($command->effort, $family->effortChoices(), true)) {
            throw NewChatChoiceRefused::unknownEffort($family->key, $command->effort);
        }
    }
}
