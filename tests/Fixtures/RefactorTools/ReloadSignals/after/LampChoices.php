<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\Pages\Contracts\ProjectChoiceSource;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;
use App\Engine\Records\Attributes\ReloadSignal;

/**
 * Every lamp, to choose from by its name.
 */
#[ReloadSignal(LampEvent::class)]
final readonly class LampChoices implements ProjectChoiceSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(string $projectId): bool
    {
        return true;
    }
}
