<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Dialogs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Core\Agents\Data\AccountSettingsData;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The settings of an account: its name, who may use it, signing in again and removing it. Only its owner opens it.
 */
#[DialogComponent('components/dialog/AccountSettingsDialog')]
final readonly class AccountSettingsDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private CurrentActor $current,
        private UserReader $users,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): AccountSettingsData
    {
        $account = Account::query()->findOrFail($this->request->recordId());

        if (! $account->isOwnedBy($this->current->actor())) {
            throw new NotFoundHttpException();
        }

        $signIn = AddAccountDialogData::signInAgainAction($account->id);
        $removal = AccountMenu::removalOf($account);

        return AccountSettingsData::from([
            'title' => $account->label,
            'renameUrl' => ReaderActionAddress::of(UpdateAccountCommand::class, $account->id),
            'everyone' => Option::when(! $account->isLocal(), static fn (): ReaderSettingData => self::everyoneOf($account)),
            'isForEveryone' => $account->is_for_everyone,
            'users' => $account->isLocal() ? [] : $this->usersOf($account),
            'actions' => $account->isLocal() ? [$removal] : [$signIn, $removal],
        ]);
    }

    /**
     * The choice between everyone and the users its owner chooses.
     */
    private static function everyoneOf(Account $account): ReaderSettingData
    {
        return self::settingOf(
            $account,
            __('agents.account.users.available_to'),
            __('agents.account.users.everyone'),
            __('agents.account.users.chosen'),
            $account->is_for_everyone,
        );

    }

    /**
     * Each other user with the choice of whether they may use the account.
     *
     * @param  Account  $account
     * @return list<ReaderSettingData>
     */
    private function usersOf(Account $account): array
    {
        $others = array_filter($this->users->all(), static fn (Actor $user): bool => ! $account->isOwnedBy($user));

        return array_values(array_map(
            static fn (Actor $user): ReaderSettingData => self::settingOf(
                $account,
                $user->name(),
                __('agents.account.users.allowed'),
                __('agents.account.users.not_allowed'),
                $account->isAllowedFor($user->actorId()),
                ['user' => $user->actorId()],
            ),
            $others,
        ));
    }

    /**
     * A choice between sharing the account and not.
     *
     * @param  Account  $account
     * @param  string  $title
     * @param  string  $allowed
     * @param  string  $refused
     * @param  bool  $isAllowed
     * @param  array<string, string>  $values
     * @return ReaderSettingData
     */
    private static function settingOf(
        Account $account,
        string $title,
        string $allowed,
        string $refused,
        bool $isAllowed,
        array $values = [],
    ): ReaderSettingData {
        $actionOf = static fn (string $label, int $choice): PageActionData => PageActionData::ofCommand(
            $label,
            ShareAccountCommand::class,
            $account->id,
            [
                ...$values,
                'isAllowed' => $choice,
            ],
        );

        return ReaderSettingData::from([
            'title' => $title,
            'choices' => [
                ReaderChoiceData::ofAction($actionOf($allowed, 1), $isAllowed),
                ReaderChoiceData::ofAction($actionOf($refused, 0), ! $isAllowed),
            ],
        ]);
    }
}
