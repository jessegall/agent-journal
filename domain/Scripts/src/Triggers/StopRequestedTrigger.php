<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Dto\StopPayload;
use Override;

/**
 * The hook StopRequested.
 */
final readonly class StopRequestedTrigger extends HookTrigger
{
    public function __construct(
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return HookType::StopRequested->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function domain(): string
    {
        return AgentsDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): HookType
    {
        return HookType::StopRequested;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return StopPayload::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $changedFiles = $this->runs->changedFilesOfActor($actor->actorId());

        return new Some(StopPayload::from($occurrence, $changedFiles));
    }
}
