<?php

declare(strict_types=1);

namespace Domain\Integrations\Triggers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use Domain\Integrations\Models\DescribedService;
use Override;

/**
 * The connected accounts that can be chosen.
 */
final readonly class IntegrationAccountChoices implements TriggerChoices
{
    public function __construct(private IntegrationTargetReader $targets, private CurrentActor $actor) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        return $this->targets->choosableBy($this->actor->actor())
            ->map(static fn (DescribedService $service): TriggerChoiceData => new TriggerChoiceData(
                IntegrationTargetReader::nameOf($service->account),
                [$service->account_id],
            ))
            ->values()
            ->all();
    }
}
