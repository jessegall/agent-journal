<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\FollowedAccountLoginRequest;
use Domain\Core\Agents\Data\ConnectedAccountData;
use Override;

/**
 * Reads the account the sign-in this tab follows connected: none before it connected, and none for somebody else's.
 *
 * @implements PageResolver<list<ConnectedAccountData>>
 */
final readonly class ConnectedAccountsResolver implements PageResolver
{
    public function __construct(private CurrentActor $current, private FollowedAccountLoginRequest $request) {}

    /**
     * The connected account of the followed sign-in, in a list; an empty one without it.
     *
     * @return list<ConnectedAccountData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->request->loginId()->flatMap($this->accountOf(...))->map(self::listedDataOf(...))->getOrElse([]);
    }

    /**
     * The account the viewer's sign-in of this id made once it connected; the account keeps the sign-in's id.
     *
     * @param  string  $id
     * @return Option<Account>
     */
    private function accountOf(string $id): Option
    {
        $login = AccountLogin::query()->forActorNewestFirst($this->current->actor())->whereKey($id)->option();

        return $login->filter(self::isConnected(...))->flatMap(self::madeAccountOf(...));
    }

    /**
     * Whether the sign-in connected its account.
     */
    private static function isConnected(AccountLogin $login): bool
    {
        return $login->status->is(AccountLoginStatus::Connected);
    }

    /**
     * The account the sign-in made.
     *
     * @param  AccountLogin  $login
     * @return Option<Account>
     */
    private static function madeAccountOf(AccountLogin $login): Option
    {
        return Account::query()->whereKey($login->id)->option();
    }

    /**
     * The dialog's view of the account, in a list.
     *
     * @param  Account  $account
     * @return list<ConnectedAccountData>
     */
    private static function listedDataOf(Account $account): array
    {
        $renameUrl = ReaderActionAddress::of(UpdateAccountCommand::class, $account->id);

        return [
            ConnectedAccountData::from([
                'label' => $account->label,
                'renameUrl' => $renameUrl,
            ]),
        ];
    }
}
