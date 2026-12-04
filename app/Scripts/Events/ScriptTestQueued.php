<?php

declare(strict_types=1);

namespace App\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;

final readonly class ScriptTestQueued implements ScriptTestEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
