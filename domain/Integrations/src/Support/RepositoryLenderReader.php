<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\LentRepository;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Illuminate\Support\Collection;

/**
 * Finds whose account a repository on the list of a chat needs: that of the user a project was connected with, when who put
 * it on the list has none a project uses for it.
 */
final readonly class RepositoryLenderReader
{
    public function __construct(private ChatAccountReader $chatAccounts) {}

    /**
     * How each line of the chat that needs the account of somebody else stands, by the id of the line, read once for
     * all of them.
     *
     * @param  string  $chatId
     * @param  Collection<int, ChatRepository>  $lines  of the chat
     * @return array<string, LentRepository>
     */
    public function lentIn(string $chatId, Collection $lines): array
    {
        $lenders = $this->lendersOf($lines);

        if ($lenders === []) {
            return [];
        }

        $accounts = new Collection(array_values($lenders))->unique('id')->values();
        $accountIds = array_column($accounts->all(), 'id');
        $requests = RepositoryRequest::query()->forAccounts($accountIds)->forChat($chatId)->oldest('id')->get();
        $open = $this->chatAccounts->openIn($chatId, $accounts);
        $lent = [];

        foreach ($lines as $line) {
            if (! isset($lenders[$line->id])) {
                continue;
            }

            foreach ($line->address() as $address) {
                $account = $lenders[$line->id];

                $asking = Option::fromValue($requests->first(
                    static fn (RepositoryRequest $request): bool => $request->account_id === $account->id
                        && $request->includes($address),
                ));

                $lent[$line->id] = new LentRepository(
                    ownerActorId: $account->owner_actor_id,
                    isOpen: $open->includes($account, $address),
                    isAsked: $asking->isDefined(),
                    answer: $asking->map(static fn (RepositoryRequest $request): RepositoryAnswer => $request->answerTo(
                        $address,
                    )),
                );
            }
        }

        return $lent;
    }

    /**
     * The account of somebody else the repository needs; none when it needs none.
     *
     * @param  ChatRepository  $repository
     * @return Option<IntegrationAccount>
     */
    public function lenderOf(ChatRepository $repository): Option
    {
        return Option::fromArraysValue($this->lendersOf(new Collection([$repository])), $repository->id);
    }

    /**
     * The account of somebody else each repository that needs one needs, by the id of its line.
     *
     * @param  Collection<int, ChatRepository>  $lines
     * @return array<string, IntegrationAccount>
     */
    private function lendersOf(Collection $lines): array
    {
        $addresses = $lines->flatMap(static fn (ChatRepository $line): array => [...$line->address()])->all();

        if ($addresses === []) {
            return [];
        }

        $uses = ProjectGithubAccount::query()->forRepositories(array_values($addresses))->oldest('id')->get();
        $usedIds = $uses->flatMap(static fn (ProjectGithubAccount $use): array => [...$use->account_id]);
        $accounts = IntegrationAccount::query()->whereKey($usedIds->unique()->values()->all())->get()->keyBy('id');
        $lenders = [];

        foreach ($lines as $line) {
            foreach ($line->address() as $address) {
                $used = $uses
                    ->filter(static fn (ProjectGithubAccount $use): bool => $use->isAt($address))
                    ->flatMap(static fn (ProjectGithubAccount $use): array => [
                        ...$use->account_id->flatMap(static fn (string $id): Option => Option::fromValue(
                            $accounts->get($id),
                        )),
                    ]);

                if ($used->isNotEmpty() && ! $used->contains(self::isOfAsker(?, $line))) {
                    $lenders[$line->id] = $used->firstOrFail();
                }
            }
        }

        return $lenders;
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
