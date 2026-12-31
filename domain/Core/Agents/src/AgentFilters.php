<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Which agents to read.
 *
 * @extends ResourceFilters<Agent>
 */
final readonly class AgentFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }

    /**
     * The agents these actors are, the newest first; an actor that is no agent gives none.
     *
     * @param  string|list<string>  ...$actorIds
     * @return self
     */
    public static function forActors(string|array ...$actorIds): self
    {
        $ids = ArgumentReader::itemsOf($actorIds);

        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forActorIds($ids));
    }

    /**
     * Keeps the agents that dropped out in the middle of work and have not come back.
     */
    public function droppedOut(): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->droppedOut());
    }

    /**
     * The agents given their work in the inbox, as child agents are.
     */
    public static function givenWorkIn(string $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->givenWorkIn($inboxId));
    }

    /**
     * The agents the actor gave work itself, the newest first.
     */
    public static function givenWorkBy(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->givenWorkBy($actorId));
    }

    /**
     * The agents no other agent started, the newest first.
     */
    public static function main(): self
    {
        return self::all()->withoutStarted();
    }

    /**
     * The agents a user owns that no other agent started, the newest first.
     */
    public static function mainOf(string $ownerActorId): self
    {
        return self::main()->ownedBy($ownerActorId);
    }

    /**
     * The agents above that of the actor, at any depth; none for an agent no other started.
     */
    public static function above(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->above($actorId));
    }

    /**
     * Those whose agent program started the actor inside itself, the nearest first; nobody for any other agent.
     */
    public static function nativeGiversOf(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->nativeGiversOf($actorId));
    }

    /**
     * The child agents of the actor, at any depth.
     */
    public static function below(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->below($actorId));
    }

    /**
     * The named agents and every agent above them.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function withAncestors(array $actorIds): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withAncestors($actorIds));
    }

    /**
     * Keeps the agents with no remaining agent above them.
     */
    public function withoutParent(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withoutParent());
    }

    /**
     * The agent that started that of the actor; none for an agent no other started.
     */
    public static function parentOf(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->parentOf($actorId));
    }

    /**
     * The child agents started in the subject, such as a chat, the newest first.
     */
    public static function startedIn(string $subject): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inSubject($subject));
    }

    /**
     * The child agents started in the chat of the inbox.
     */
    public static function startedInInbox(string $inboxId): self
    {
        return self::startedIn(InboxSubject::of($inboxId));
    }

    /**
     * The child agents started in the subject with those they started themselves, at any depth, the newest first.
     */
    public static function startedUnder(string $subject): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->underSubject($subject));
    }

    /**
     * Those among the actors.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public function amongActors(array $actorIds): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forActorIds($actorIds));
    }

    /**
     * The agents that work for the user.
     */
    public function ownedBy(string $ownerActorId): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->ownedBy($ownerActorId));
    }

    /**
     * The agents no other agent gave work.
     */
    public function withoutHandedWork(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withoutWork());
    }

    /**
     * The agents without those another agent started, also when the agent that started one is gone.
     */
    public function withoutStarted(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->main());
    }

    /**
     * The agents another agent started.
     */
    public function started(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->started());
    }

    /**
     * The agents without those the journal uses for itself, as every list, picker and total has them.
     */
    public function listed(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->listed());
    }

    /**
     * The agents still shown in the lists.
     */
    public function undismissed(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->undismissed());
    }

    /**
     * The agents that can still work, which every count of agents has.
     */
    public function ableToWork(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->ableToWork());
    }

    /**
     * The agents that can work no more.
     */
    public function spent(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->spent());
    }

    /**
     * The agents that take new tasks.
     */
    public function takingNewTasks(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->takingNewTasks());
    }

    /**
     * The agents that take no new tasks.
     */
    public function takingNoNewTasks(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->takingNoNewTasks());
    }

    /**
     * The agents somebody still needs: those shown in the lists, and those their agent keeps.
     */
    public function retained(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->retained());
    }

    /**
     * The agents that changed most recently first.
     */
    public function recentlyChanged(): self
    {
        return $this->inOrder(
            static fn (ModelQuery $query): ModelQuery => $query->latest('updated_at')->newestNumberFirst(),
        );
    }
}
