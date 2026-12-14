<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\MarkActorOffline;

use App\Engine\Bus\Command;

/**
 * Takes the actor offline at once, as when the program it ran in closed; an actor that never gave a sign stays as it is.
 */
final readonly class MarkActorOfflineCommand extends Command
{
    public function __construct(public string $actorId) {}
}
