<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\PreparedCall;
use App\Deprecated\Drivers\Hooks\CallStages\RestoredCall;
use App\Deprecated\States\StackRestorer;

/**
 * Restores the agent's stack from its locked row. The restorer holds request state, so it is asked for per call.
 *
 * @deprecated
 */
final readonly class RestoreStack implements Pipe
{
    public function __construct(private StackRestorer $restorer) {}

    public function handle(PreparedCall $prepared): RestoredCall
    {
        return $prepared->restored($this->restorer->restore($prepared->record->frames, $prepared->record->target));
    }
}
