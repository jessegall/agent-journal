<?php

declare(strict_types=1);

namespace Domain\Delegation\Triggers;

use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use App\Engine\Triggers\JournalToolWords;
use Override;

/**
 * Every way of starting work with another agent, or one of them.
 */
final readonly class DispatchToolChoices implements TriggerChoices
{
    public function __construct(private DispatchTools $tools) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        $each = array_map(
            static fn (string $tool): TriggerChoiceData => new TriggerChoiceData(JournalToolWords::of($tool), [$tool]),
            $this->tools->names(),
        );

        return [new TriggerChoiceData(__('delegation.triggers.every_way'), []), ...$each];
    }
}
