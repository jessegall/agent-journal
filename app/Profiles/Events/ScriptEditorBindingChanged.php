<?php

declare(strict_types=1);

namespace App\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A script editor's binding changed: its save grant, its idle deadline, or it stopped or was removed.
 */
final readonly class ScriptEditorBindingChanged implements ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(public string $bindingId, public string $profileKey) {}
}
