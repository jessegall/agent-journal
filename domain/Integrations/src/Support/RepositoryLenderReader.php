<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryRequest;

/**
 * Finds whose account a repository on the list of a chat needs: that of the user a project was connected with, when who put
 * it on the list has none a project uses for it.
 */
final readonly class RepositoryLenderReader
{
    /**
     * The account of somebody else the repository needs; none when it needs none.
     *
     * @param  ChatRepository  $repository
     * @return Option<IntegrationAccount>
     */
    public function lenderOf(ChatRepository $repository): Option
    {
        foreach ($repository->address() as $address) {
            $uses = ProjectGithubAccount::query()->forRepository($address)->oldest('id')->get();

            $accounts = $uses->flatMap(static fn (ProjectGithubAccount $use): array => [...$use->findAccount()]);

            if ($accounts->isNotEmpty() && ! $accounts->contains(self::isOfAsker(?, $repository))) {
                return new Some($accounts->firstOrFail());
            }
        }

        return new None();
    }

    /**
     * What its user was asked for the repository in the chat; none when nobody asked yet.
     *
     * @param  ChatRepository  $repository
     * @param  IntegrationAccount  $account
     * @return Option<RepositoryRequest>
     */
    public function requestFor(ChatRepository $repository, IntegrationAccount $account): Option
    {
        foreach ($repository->address() as $address) {
            $requests = RepositoryRequest::query()
                ->forAccount($account->id)
                ->forChat($repository->inbox_id)
                ->oldest('id')
                ->get();

            $asking = $requests->first(static fn (RepositoryRequest $request): bool => $request->includes($address));

            return Option::fromValue($asking);
        }

        return new None();
    }

    /**
     * Whether the account is of the one who gave the repository.
     */
    private static function isOfAsker(IntegrationAccount $account, ChatRepository $repository): bool
    {
        return $account->owner_actor_id === $repository->actor_id;
    }
}
