<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Docker\Dtos\Mount;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A program to start: its name, its arguments in order, the folder it runs in and the account it runs on.
 */
final readonly class ProgramStartOptions
{
    /**
     * The folder holding the journal's published instructions, which the program reads in place of the project's own
     * instruction files; none to leave the program the project's files.
     *
     * @var Option<string>
     */
    public Option $instructionsFolder;

    /**
     * @param  string  $actorId
     * @param  string  $program
     * @param  list<string>  $arguments
     * @param  string  $workingFolder
     * @param  array<string, string>  $environment
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     * @param  list<Mount>  $mounts  folders the program's container holds besides its own
     */
    public function __construct(
        public string $actorId,
        public string $program,
        public array $arguments,
        public string $workingFolder,
        public Option $accountId,
        public array $environment = [],
        public array $mounts = [],
    ) {
        $this->instructionsFolder = None::create();
    }

    /**
     * The same start with the journal's published instructions in the folder.
     */
    public function withInstructions(string $folder): self
    {
        return clone ($this, ['instructionsFolder' => new Some($folder)]);
    }
}
