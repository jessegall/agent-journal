<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Pages\Contracts\PageResolver;

/**
 * Reads the viewer's newest provider login, which the add account dialog follows.
 *
 * @implements PageResolver<list<AccountLoginResource>>
 */
final readonly class AccountLoginsResolver implements PageResolver
{
    public function __construct(private CurrentActor $current) {}

    /**
     * The viewer's newest provider login; none before the viewer started one.
     *
     * @return list<AccountLoginResource>
     */
    public function resolve(): array
    {
        $viewer = $this->current->actor();
        $logins = AccountLogin::query()->ofActorNewestFirst($viewer)->limit(1)->get();

        return array_values($logins->map->asResource()->all());
    }
}
