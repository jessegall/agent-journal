<?php

declare(strict_types=1);

namespace Domain\Integrations\Triggers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Some;
use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Models\DescribedService;
use Override;

/**
 * Every action, or one of them, of each account that can be chosen.
 */
final readonly class IntegrationActionChoices implements TriggerChoices
{
    public function __construct(private IntegrationTargetReader $targets, private CurrentActor $actor) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        $each = $this->targets->choosableBy($this->actor->actor())->flatMap(self::choicesOf(...));

        return [new TriggerChoiceData(__('integrations.triggers.any_action'), []), ...$each->values()->all()];
    }

    /**
     * The actions of one account.
     *
     * @param  DescribedService  $service
     * @return list<TriggerChoiceData>
     */
    private static function choicesOf(DescribedService $service): array
    {
        return array_map(
            static fn (IntegrationActionData $action): TriggerChoiceData => new TriggerChoiceData(
                $action->label,
                [$action->key],
                new Some($service->account_id),
            ),
            $service->definition->actions,
        );
    }
}
