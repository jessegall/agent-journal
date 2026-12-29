<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far the runs of a chat were when a value of it was read, by which a page knows an older value from a newer one.
 */
#[TypeScript]
final class ChatRunMomentData extends JournalData
{
    /**
     * @param  string  $runId  the newest run of the chat, whose id is higher than that of each run before it
     * @param  int  $call  the number of that run's newest hook call, none yet being zero
     * @param  bool  $isOver  whether that run is in no turn
     */
    public function __construct(
        public readonly string $runId,
        public readonly int $call,
        public readonly bool $isOver,
    ) {}
}
