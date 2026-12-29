<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Shell\Data\EndedLeftCommandData;
use App\Engine\Shell\Dto\LeftCommand;
use Carbon\CarbonImmutable;
use Psr\Log\LoggerInterface;

/**
 * Writes in the system log what was ended in a container because no command that runs used it, with its name and its age,
 * so what left it there can be repaired.
 */
final readonly class LeftCommandLog
{
    public function __construct(
        private ActorNameReader $names,
        private LoggerInterface $log,
        private LeftCommandHistory $recent,
    ) {}

    /**
     * Writes a line for the command that was ended in the container of the agent.
     */
    public function record(string $actorId, LeftCommand $command): void
    {
        $agent = $this->names->nameOf($actorId);

        $text = __('core.engine.shell.left_command_log.record.text', [
            'command' => $command->name,
            'container' => $command->container,
            'agent' => $agent,
            'minutes' => $command->minutes,
        ]);

        $this->log->warning($text, [
            'command' => $command->name,
            'container' => $command->container,
            'minutes' => $command->minutes,
            'actor' => $actorId,
        ]);

        $ended = EndedLeftCommandData::from([
            'name' => $command->name,
            'container' => $command->container,
            'agent' => $agent,
            'endedAt' => CarbonImmutable::now()->getTimestamp(),
        ]);

        $this->recent->add($ended);
    }
}
