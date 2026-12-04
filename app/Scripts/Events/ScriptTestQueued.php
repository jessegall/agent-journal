<?php

declare(strict_types=1);

namespace App\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Scripts\Contracts\ScriptTestRunEvent;

final readonly class ScriptTestQueued implements ScriptTestRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
