<?php

declare(strict_types=1);

namespace Domain\Chat\Events\Concerns;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Events\ChatEvent;
use Override;

/**
 * An event about a mark that joins the changes of the conversation, or those of its steps when the mark is a step.
 *
 * @phpstan-require-implements ChoosesItsGroups
 */
trait SeparatesSteps
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return match ($group) {
            ChatEvent::class => ! $this->isStep,
            ChatStepEvent::class => $this->isStep,
            default => true,
        };
    }
}
