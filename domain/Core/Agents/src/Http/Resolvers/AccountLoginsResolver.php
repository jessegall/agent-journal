<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\FollowedAccountLoginRequest;
use Override;

/**
 * Reads the sign-in this tab follows: the one its address names, when the viewer started it. Two tabs each follow their
 * own.
 *
 * @implements PageResolver<list<AccountLoginResource>>
 */
final readonly class AccountLoginsResolver implements PageResolver
{
    public function __construct(private CurrentActor $current, private FollowedAccountLoginRequest $request) {}

    /**
     * The sign-in the address names; none without one, and none for somebody else's.
     *
     * @return list<AccountLoginResource>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->request->loginId()->map($this->loginsWith(...))->getOrElse([]);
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
