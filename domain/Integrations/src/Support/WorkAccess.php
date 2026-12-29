<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Models\RepositoryPublication;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gets the permit for work from the access of whoever started it, as that is at the moment.
 */
#[Scoped]
final readonly class WorkAccess
{
    public function __construct(
        private UserAccess $users,
        private ChatAccess $chats,
        private TurnChatReader $turns,
        private ActorResolver $actors,
    ) {}

    /**
     * The permit for what the actor does now with the account.
     */
    public function permitNow(Actor $actor, IntegrationAccount $account): KeyPermit
    {
        if (self::isUser($actor)) {
            return $this->users->permitFor($actor, $account);
        }

        return $this->chats->permitForWork($actor, $this->turns->chatsOf($actor->actorId()), $account);
    }

    /**
     * The permit to import the repository now with the account.
     */
    public function permitToImport(Actor $actor, IntegrationAccount $account, string $repository): KeyPermit
    {
        if (self::isUser($actor)) {
            return $this->users->permitFor($actor, $account);
        }

        $chats = $this->turns->chatsOf($actor->actorId());

        return $this->chats->permitToClone($actor, $chats, $account, $repository);
    }

    /**
     * The permit to clone the repository of the import: for one of an agent, as the chats of that turn allow it now.
     */
    public function permitForImport(RepositoryImport $import): KeyPermit
    {
        $actor = $this->actors->actorOf($import->actor_id);

        if (self::isUser($actor)) {
            return $import->project_id
                ->map($this->users->permitForProject($actor, $import->account, ?))
                ->getOrCall(fn (): KeyPermit => $this->users->permitFor($actor, $import->account));
        }

        $chats = $this->turns->chatsOfCaller(new ContainerCaller($import->actor_id, $import->work_subjects));

        return $this->chats->permitToClone($actor, $chats, $import->account, $import->repository);
    }

    /**
     * The permit to publish the project, which only a user starts.
     */
    public function permitForPublication(RepositoryPublication $publication): KeyPermit
    {
        $user = $this->actors->actorOf($publication->actor_id);

        return $this->users->permitForProject($user, $publication->account, $publication->project_id);
    }

    /**
     * Whether the actor is a user of the journal.
     */
    private static function isUser(Actor $actor): bool
    {
        return new UserActorType()->includes($actor);
    }
}
