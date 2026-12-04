<?php

declare(strict_types=1);

namespace App\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Scripts\Contracts\ScriptTestRunEvent;

final readonly class ScriptTestProgressed implements ClientUpdate, ScriptTestRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
