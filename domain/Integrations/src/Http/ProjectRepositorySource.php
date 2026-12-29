<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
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
        $found = $this->projects->findMany(ProjectFilters::all()->withRepository()->only(...$projects));
        $repositories = [];

        foreach ($found as $project) {
            foreach ($project->repositoryAddress()->flatMap(RepositoryAddress::read(...)) as $address) {
                if (self::hasLimitedAccount($viewer, $address)) {
                    $repositories[] = StartRepositoryData::from([
                        'project' => $project->id,
                        'name' => $address->displayName(),
                        'isOpened' => $this->isMadeByUser($project) || self::isAmong($usedLines, $address),
                    ]);
                }
            }
        }

        return $repositories;
    }

    /**
     * Whether an account of the user at the server of the repository opens that of its project alone in a new chat.
     */
    private static function hasLimitedAccount(Actor $viewer, RepositoryAddress $address): bool
    {
        return IntegrationAccount::query()
            ->forOwners([$viewer->actorId()])
            ->get()
            ->contains(static fn (IntegrationAccount $account): bool => $account->givesGitAccess()
                && $account->isOnServerOf($address)
                && $account->new_chats->is(ChatAccountAccess::Chosen));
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

    /**
     * Whether a user made the project, and no agent.
     */
    private function isMadeByUser(ProjectContract $project): bool
    {
        return array_any($this->users->all(), static fn (Actor $user): bool => $user->actorId() === $project->actorId);
    }
}
