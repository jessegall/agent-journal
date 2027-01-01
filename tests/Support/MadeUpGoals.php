<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalOffer;
use Illuminate\Container\Container;
use Override;
use Throwable;

/**
 * A made-up second kind of goal: a test says what it offers and reads what it granted.
 */
final class MadeUpGoals implements GoalItemSource, GoalSource
{
    /**
     * What it offers whoever asks.
     *
     * @var Option<GoalOffer>
     */
    public Option $offer;

    /**
     * The actors that work on something of this kind.
     *
     * @var list<string>
     */
    public array $busyActorIds = [];

    /**
     * The goals the agents have of this kind.
     *
     * @var list<GoalItem>
     */
    public array $held = [];

    /**
     * The offers it was told to grant.
     *
     * @var list<GoalOffer>
     */
    public array $granted = [];

    /**
     * The actor acting each time it was asked for an offer or told to grant one.
     *
     * @var list<string>
     */
    public array $actingIds = [];

    /**
     * What it throws whatever it is asked.
     *
     * @var Option<Throwable>
     */
    public Option $failure;

    /**
     * What it throws when told to grant.
     *
     * @var Option<Throwable>
     */
    public Option $grantFailure;

    public function __construct()
    {
        $this->offer = new None();
        $this->failure = new None();
        $this->grantFailure = new None();
    }

    /**
     * An offer of this kind for the agent.
     *
     * @param  string  $actorId
     * @param  int  $priority
     * @param  bool  $isAssigned
     * @param  class-string<GoalSource>  $source  the source the offer says it is of
     * @param  Option<string>  $giverActorId  who gave the work, else the agent itself
     * @return GoalOffer
     */
    public function offerFor(
        string $actorId,
        int $priority = 20,
        bool $isAssigned = true,
        string $source = self::class,
        Option $giverActorId = new None(),
    ): GoalOffer {
        return new GoalOffer(
            source: $source,
            record: new RecordReference('made_up', 'loan'),
            actorId: $actorId,
            giverActorId: $giverActorId->getOrElse($actorId),
            holderRevision: 1,
            priority: $priority,
            isAssigned: $isAssigned,
            isOrdered: false,
        );
    }

    #[Override]
    public function bestFor(string $actorId): Option
    {
        $this->noteActing();
        $this->failWith($this->failure);

        return $this->offer;
    }

    #[Override]
    public function grant(GoalOffer $offer): bool
    {
        $this->noteActing();
        $this->failWith($this->grantFailure);
        $this->granted[] = $offer;

        return true;
    }

    #[Override]
    public function activeAmong(array $actorIds): array
    {
        $this->failWith($this->failure);

        return $this->busyActorIds;
    }

    #[Override]
    public function items(array $actorIds): array
    {
        $this->failWith($this->failure);

        return array_values(array_filter(
            $this->held,
            static fn (GoalItem $item): bool => in_array($item->actorId, $actorIds, true),
        ));
    }

    /**
     * Throws what a test told it to, if anything.
     *
     * @param  Option<Throwable>  $failure
     */
    private function failWith(Option $failure): void
    {
        foreach ($failure as $thrown) {
            throw $thrown;
        }
    }

    /**
     * Keeps who acts now.
     */
    private function noteActing(): void
    {
        $current = Container::getInstance()->make(CurrentActor::class);

        $this->actingIds[] = $current->actingId()->getOrElse('nobody');
    }
}
