<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\Pages\Contracts\ProjectChoiceSource;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;

/**
 * Every lamp, to choose from by its name.
 */
final readonly class LampChoices implements ProjectChoiceSource
{
    /**
     * A lamp changes the choices.
     */
    #[Override]
    public function invalidatedBy(): array
    {
        return [
            LampEvent::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(string $projectId): bool
    {
        return true;
    }
}
