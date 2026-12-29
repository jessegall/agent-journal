<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\Option;
use App\Engine\Shell\Lines\ShellLineReader;

/**
 * Judges by the profile of an actor a command the journal runs for it.
 */
final readonly class CommandRules
{
    public function __construct(private AgentAccessReader $access, private ShellLineReader $lines) {}

    /**
     * Why the actor may not run the command: it has no shell, or it only reads and the command changes files.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @return Option<string>
     */
    public function refusalOf(string $actorId, string $command): Option
    {
        $access = $this->access->accessOf($actorId);

        foreach ($access->shellRefusal() as $refusal) {
            return Option::fromValue($refusal);
        }

        return Option::when(
            $access->onlyReads() && $this->lines->read($command)->changesFiles,
            __('profiles.prompts.only_reads'),
        );
    }
}
