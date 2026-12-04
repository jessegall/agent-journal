<?php

declare(strict_types=1);

namespace App\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

final readonly class ScriptTestProgressed implements ScriptTestEvent, ClientUpdate
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
