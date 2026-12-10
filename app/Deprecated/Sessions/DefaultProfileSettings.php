<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions;

use App\Messages\Enums\ReaderAction;
use App\Deprecated\Sessions\Contracts\ProfileSettingsReader;
use App\Deprecated\Sessions\Support\StartProfileKey;

/** Uses the agent's built-in settings while no saved profiles are available. 
 * @deprecated
 */
final readonly class DefaultProfileSettings implements ProfileSettingsReader
{
    public function keyOf(string $recordId): string|null
    {
        return null;
    }

    public function messageWork(StartProfileKey $key, int $revision): ReaderAction
    {
        return ReaderAction::Participate;
    }

    public function skillAccesses(StartProfileKey $key): array
    {
        return [];
    }

    public function skillChoices(): array
    {
        return [];
    }
}
