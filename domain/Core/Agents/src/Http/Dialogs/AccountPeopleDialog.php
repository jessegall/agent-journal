<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use App\Models\User;
use Domain\Core\Agents\Data\AccountPeopleData;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Who may use an account: everyone, or the users its owner chooses. Only the owner opens it.
 */
#[DialogComponent('components/dialog/AccountPeopleDialog')]
final readonly class AccountPeopleDialog implements PageDialog
{
    public function __construct(private DialogRequest $request, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): AccountPeopleData
    {
        $account = Account::query()->findOrFail($this->request->recordId());

        if (! $account->isOwnedBy($this->current->actor()) || $account->isLocal()) {
            throw new NotFoundHttpException();
        }

        $everyone = self::settingOf(
            $account,
            __('agents.account.people.available_to'),
            __('agents.account.people.everyone'),
            __('agents.account.people.chosen'),
            $account->is_for_everyone,
        );

        $others = User::query()->whereKeyNot($account->owner_actor_id)->orderBy('name')->get();

        return new AccountPeopleData($everyone, $account->is_for_everyone, array_values($others->map(
            static fn (User $user): ReaderSettingData => self::settingOf(
                $account,
                $user->name,
                __('agents.account.people.allowed'),
                __('agents.account.people.not_allowed'),
                $account->isAllowedFor($user->id),
                ['user' => $user->id],
            ),
        )->all()));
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
            [...$values, 'isAllowed' => $choice],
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
