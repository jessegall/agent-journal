<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Data\SkillReadingData;
use Illuminate\Support\Str;

/**
 * Records each real read of a skill, with the body that was delivered, for the chat of the run that read it; a read
 * outside a run records nothing.
 */
final readonly class SkillReadingRecorder
{
    public function __construct(
        private CurrentRun $run,
        private CommandBus $commands,
        private DisplayDelivery $delivery,
    ) {}

    /**
     * Records the committed reading for the run behind the request; a failure to show it never undoes the read.
     */
    public function offer(SkillReadingData $reading): void
    {
        foreach ($this->run->origin() as $origin) {
            $command = new RecordSkillReadingCommand($origin, (string) Str::ulid(), $reading);

            $this->delivery->attempt(RecordSkillReadingCommand::class, fn () => $this->commands->dispatch($command));
        }
    }
}
