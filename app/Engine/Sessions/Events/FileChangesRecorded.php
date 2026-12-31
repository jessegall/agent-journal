<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Publishing\Contracts\OneAgentChange;

/**
 * A driver run's file watcher reported files the run changed.
 */
final readonly class FileChangesRecorded implements DriverRunEvent, FileChangeEvent, OneAgentChange
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $responsibleActorId  the actor whose stop waits for the checks of the changes: that of the run,
     *                                      or, for a native agent, that of the run it works in
     * @param  bool  $touchesInstructions  whether one of the files can be of the instructions or the skills of an agent
     * @param  list<string>  $paths  the files in the folder the run works in, by their path from there
     * @param  bool  $isByNativeAgent  whether a native agent of the run made the changes, in the folder it shares with it
     * @param  list<string>  $movedFromPaths  the paths files moved away from, from the same folder
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $responsibleActorId,
        public bool $touchesInstructions = false,
        public array $paths = [],
        public bool $isByNativeAgent = false,
        public array $movedFromPaths = [],
    ) {}

    /**
     * Whether an agent reads the file as an instruction or a part of a skill: a text in Markdown, as one can take in any
     * other, or a file in a folder of skills.
     */
    public static function isInstruction(string $path): bool
    {
        return str_ends_with(strtolower($path), '.md') || str_contains("/{$path}", '/skills/');
    }
}
