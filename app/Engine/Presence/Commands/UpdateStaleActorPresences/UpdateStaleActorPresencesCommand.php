<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateStaleActorPresences;

use App\Engine\Bus\Command;

/**
 * Takes offline every online actor that gave no sign for the minutes given.
 *
 * @extends Command<null>
 */
final readonly class UpdateStaleActorPresencesCommand extends Command
{
    /**
     * @param  int  $offlineAfterMinutes
     * @param  list<string>  $workingActorIds  the stale agents still at work in their container, looked up beforehand
     */
    public function __construct(public int $offlineAfterMinutes, public array $workingActorIds) {}
}
