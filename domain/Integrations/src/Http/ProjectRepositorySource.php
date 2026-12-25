<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\StartRepositorySource;
use Domain\Chat\Data\StartRepositoryData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;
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
final readonly class ProjectRepositorySource implements StartRepositorySource
{
    public function __construct(private ProjectsApi $projects, private UserReader $users) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoriesOf(array $projects, Actor $viewer): array
    {
        if ($projects === [] || ! self::hasLimitedAccount($viewer)) {
            return [];
        }

        $usedLines = ChatRepository::query()->addedBy($viewer->actorId())->distinct()->get(['host', 'owner', 'name']);
        $found = $this->projects->findMany(ProjectFilters::all()->withRepository()->only(...$projects));
        $repositories = [];

        foreach ($found as $project) {
            foreach ($project->repositoryAddress()->flatMap(RepositoryAddress::read(...)) as $address) {
                if ($address->host === IntegrationManifestData::GIT_HOST) {
                    $repositories[] = StartRepositoryData::from([
                        'project' => $project->id,
                        'name' => $address->fullName(),
                        'isOpened' => $this->isMadeByUser($project) || self::isAmong($usedLines, $address),
                    ]);
                }
            }
        }

        return $repositories;
    }

    /**
     * Whether an account of the user opens the repository of its project alone in a new chat.
     */
    private static function hasLimitedAccount(Actor $viewer): bool
    {
        return IntegrationAccount::query()
            ->forOwners([$viewer->actorId()])
            ->forProvider(IntegrationManifestData::GITHUB)
            ->get()
            ->contains(static fn (IntegrationAccount $account): bool => $account->canClone()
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
