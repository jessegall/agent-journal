<?php

declare(strict_types=1);

namespace Domain\Skills\Words;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Options\Option;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Skills\Jobs\MatchSkillTriggers;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Has the skills matched after an event that some skill waits for.
 */
#[Scoped]
final readonly class LookForSkillTriggers implements EventJobSource
{
    public function __construct(private TriggerRegistry $triggers, private SkillTriggerIndex $index) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        $keys = $this->triggers->keysOn($event::class);

        return Option::when(
            array_any($keys, $this->index->waitsFor(...)),
            static fn (): MatchSkillTriggers => new MatchSkillTriggers($event),
        );
    }
}
