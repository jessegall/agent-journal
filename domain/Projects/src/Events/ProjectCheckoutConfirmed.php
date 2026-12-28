<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A checkout of the project is prepared and ready to work in.
 */
final readonly class ProjectCheckoutConfirmed implements ProjectEvent, StartPreparationEvent
{
    /**
     * @param  string  $projectId
     * @param  int  $number
     * @param  string  $checkoutId
     * @param  string  $actorId  the actor the copy is for
     */
    public function __construct(
        public string $projectId,
        public int $number,
        public string $checkoutId,
        public string $actorId,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedStep(): Option
    {
        return new Some(StartStep::CopyProject);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedFor(): Option
    {
        return new Some($this->actorId);
    }
}
