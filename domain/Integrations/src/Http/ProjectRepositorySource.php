<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Git\RepositoryAddress;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\StartRepositorySource;
use Domain\Chat\Data\StartRepositoryData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Generator;
use Illuminate\Support\Collection;
use Override;

/**
 * The repositories of projects at GitHub, which a new chat opens for a user whose account is limited to its project
 * there. The repository of a project an agent made stays closed until its user opened it in a chat before.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReadsWholeTable('the repositories of one actor, on a settings page of a project', ['chat_repositories'])]
final readonly class ProjectRepositorySource implements StartRepositorySource
{
    public function __construct(private ProjectsApi $projects, private UserReader $users) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoriesOf(array $projects, Actor $viewer): array
    {
        if ($projects === []) {
            return [];
        }

        $usedLines = ChatRepository::query()->addedBy($viewer->actorId())->distinct()->get(['host', 'owner', 'name']);
        $limited = self::limitedAccountsOf($viewer);
        $userActorIds = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->all());
        $repositories = [];

        foreach ($this->projectsWithRepository($projects) as $project) {
            foreach ($project->repositoryAddress()->flatMap(RepositoryAddress::read(...)) as $address) {
                if (! self::isAnyOnServerOf($limited, $address)) {
                    continue;
                }

                $isMadeByUser = in_array($project->actorId, $userActorIds, true);

                $repositories[] = StartRepositoryData::from([
                    'project' => $project->id,
                    'name' => $address->displayName(),
                    'isOpened' => $isMadeByUser || self::isAmong($usedLines, $address),
                ]);
            }
        }

        return $repositories;
    }

    /**
     * The projects with their repositories, read in parts, as an owner can have more than one question gives.
     *
     * @param  list<string>  $projectIds
     * @return Generator<int, ProjectContract>
     */
    private function projectsWithRepository(array $projectIds): Generator
    {
        foreach (array_chunk($projectIds, QueryLimit::RECORD_LIMIT) as $part) {
            $filters = ProjectFilters::all()->withRepository()->only($part);

            yield from $this->projects->findMany($filters)->values();
        }
    }

    /**
     * The accounts of the user that open in a new chat the repository of its project alone.
     *
     * @param  Actor  $viewer
     * @return Collection<int, IntegrationAccount>
     */
    private static function limitedAccountsOf(Actor $viewer): Collection
    {
        return IntegrationAccount::query()
            ->forOwners([$viewer->actorId()])
            ->get()
            ->filter(static fn (IntegrationAccount $account): bool => $account->givesGitAccess()
                && $account->new_chats->is(ChatAccountAccess::Chosen))
            ->toBase();
    }

    /**
     * Whether one of the accounts is at the server of the repository.
     *
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @param  RepositoryAddress  $address
     * @return bool
     */
    private static function isAnyOnServerOf(Collection $accounts, RepositoryAddress $address): bool
    {
        return $accounts->contains(static fn (IntegrationAccount $account): bool => $account->isOnServerOf($address));
    }

    /**
     * Whether one of the lines of a list names the repository.
     *
     * @param  Collection<int, ChatRepository>  $lines
     * @param  RepositoryAddress  $address
     * @return bool
     */
    private static function isAmong(Collection $lines, RepositoryAddress $address): bool
    {
        return $lines->contains(
            static fn (ChatRepository $line): bool => $line->address()->filter($address->equals(...))->isDefined(),
        );
    }
}
