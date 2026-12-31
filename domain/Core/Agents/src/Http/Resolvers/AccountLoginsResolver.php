<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use App\Http\Requests\FollowedAccountLoginRequest;
use Override;

/**
 * Reads the sign-in this tab follows: the one its address names, or the one still running for the account to sign in to
 * again, when the viewer started it.
 *
 * @implements PageResolver<list<AccountLoginResource>>
 */
final readonly class AccountLoginsResolver implements PageResolver
{
    public function __construct(
        private CurrentActor $current,
        private FollowedAccountLoginRequest $request,
        private DialogRequest $dialog,
    ) {}

    /**
     * The sign-in the address names, or the account's running one; none without either, and none for somebody else's.
     *
     * @return list<AccountLoginResource>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->request->loginId()
            ->map($this->loginsWith(...))
            ->getOrCall(fn (): array => $this->dialog->findRecordId()->map($this->runningFor(...))->getOrElse([]));
    }

    /**
     * The viewer's latest sign-in to the account again, in a list, while it runs.
     *
     * @param  string  $accountId
     * @return list<AccountLoginResource>
     */
    private function runningFor(string $accountId): array
    {
        $actorId = $this->current->actor()->actorId();

        return AccountLogin::query()->latestRenewalOf([$accountId])->get()
            ->filter(static fn (AccountLogin $login): bool => $login->actor_id === $actorId && $login->status->isLive())
            ->map->asResource()
            ->values()
            ->all();
    }

    /**
     * The viewer's sign-in of this id, in a list; an empty one for somebody else's.
     *
     * @param  string  $id
     * @return list<AccountLoginResource>
     */
    private function loginsWith(string $id): array
    {
        $logins = AccountLogin::query()->forActorNewestFirst($this->current->actor())->whereKey($id)->get();

        return $logins->map->asResource()->values()->all();
    }
}
