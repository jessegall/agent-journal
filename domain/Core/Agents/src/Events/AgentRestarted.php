<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * The journal starts an agent that dropped out again.
 */
final readonly class AgentRestarted implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  list<RecordReference>  $records  the work it goes on with
     * @param  string  $words  what each of them has it do
     * @param  string  $runId  the run that broke off
     * @param  int  $try
     */
    public function __construct(
        public string $actorId,
        public array $records,
        public string $words,
        public string $runId,
        public int $try,
    ) {}
}
