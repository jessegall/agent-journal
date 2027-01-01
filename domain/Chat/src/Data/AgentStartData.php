<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The start of one agent as its chat shows it: its steps, what it does now and why it failed.
 */
#[TypeScript]
final class AgentStartData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  DriverMarkData  $mark
     * @param  AgentStartStatus  $status
     * @param  int  $secondsRunning  how long ago it began
     * @param  string  $line  what it does now, in a few words
     * @param  list<AgentStartStepData>  $steps
     * @param  Option<AgentStartFailureData>  $failure
     * @param  Option<AgentWaitData>  $wait  what it waits for now, and what happens next; none while it goes on
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly AgentStartStatus $status,
        public readonly int $secondsRunning,
        public readonly string $line,
        #[DataCollectionOf(AgentStartStepData::class)]
        public readonly array $steps,
        public readonly Option $failure,
        #[WithCastAndTransformer(OptionCast::class, AgentWaitData::class)]
        public readonly Option $wait = new None(),
    ) {}
}
