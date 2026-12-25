<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\StopPayload;
use Override;

/**
 * The hook StopRequested.
 */
#[TriggeredBy(HookType::StopRequested, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::StopRequested->name, StopPayload::class)]
final readonly class StopRequestedTrigger extends HookTrigger
{
    public function __construct(
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $changedFiles = $this->runs->changedFilesOf(DriverRunFilters::byActors($actor->actorId())->open());

        return new Some(StopPayload::from($occurrence, $changedFiles));
    }
}
