<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;
use Domain\Scripts\ScriptEntity;

/**
 * A script editor's binding changed: its save grant, its idle deadline, or it stopped or was removed.
 */
final readonly class ScriptEditorBindingChanged implements Event, ScriptEntity
{
    use DefersUntilCommit;

    public function __construct(public string $bindingId, public string $profileKey) {}
}
