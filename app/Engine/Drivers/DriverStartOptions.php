<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a program starts with: the account it runs on, its model, its working directory, and the provider session it
 * resumes or the new session id it opens.
 */
final readonly class DriverStartOptions
{
    /**
     * The environment variable that holds the token the program's hooks call with.
     */
    public const string TOKEN_VARIABLE = 'JOURNAL_TOKEN';

    /**
     * The folder holding the journal's published instructions, which the program reads in place of the project's own
     * instruction files; none to leave the program the project's files.
     *
     * @var Option<string>
     */
    public Option $instructionsFolder;

    /**
     * The receipt of the image the program's container runs on; none for a start that leaves it to the provider image.
     *
     * @var Option<ProgramImageData>
     */
    public Option $programImage;

    /**
     * @param  string  $actorId
     * @param  Option<DriverEffort>  $effort  how hard the model thinks, such as high; none for the program's own
     * @param  string  $workingFolder
     * @param  Option<string>  $resumedSessionId
     * @param  string  $newSessionId
     * @param  array<string, string>  $environment  what the program finds in its environment, such as its hook token
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     * @param  DriverModel  $model
     * @param  list<Mount>  $mounts  folders the program's container holds besides its own
     */
    public function __construct(
        public string $actorId,
        public DriverModel $model,
        public string $workingFolder,
        public string $newSessionId,
        public array $environment = [],
        public array $mounts = [],
        public Option $accountId = new None(),
        public Option $effort = new None(),
        public Option $resumedSessionId = new None(),
    ) {
        $this->instructionsFolder = None::create();
        $this->programImage = None::create();
    }

    /**
     * The same start on the image of the receipt.
     */
    public function withProgramImage(ProgramImageData $receipt): self
    {
        return clone ($this, ['programImage' => new Some($receipt)]);
    }

    /**
     * The same start with the journal's published instructions in the folder.
     */
    public function withInstructions(string $folder): self
    {
        return clone ($this, ['instructionsFolder' => new Some($folder)]);
    }

    /**
     * The program to start with these arguments, for the actor and the account of this start, in its folder.
     *
     * @param  string  $program
     * @param  list<string>  $arguments
     * @return ProgramStartOptions
     */
    public function programStart(string $program, array $arguments): ProgramStartOptions
    {
        $start = new ProgramStartOptions(
            $this->actorId,
            $program,
            $arguments,
            $this->workingFolder,
            $this->environment,
            $this->mounts,
            $this->accountId,
        );

        foreach ($this->programImage as $receipt) {
            $start = $start->withProgramImage($receipt);
        }

        foreach ($this->instructionsFolder as $folder) {
            return $start->withInstructions($folder);
        }

        return $start;
    }

    /**
     * The same start with more in the program's environment.
     *
     * @param  array<string, string>  $environment
     * @return self
     */
    public function withEnvironment(array $environment): self
    {
        return clone ($this, ['environment' => [...$this->environment, ...$environment]]);
    }

    /**
     * The token the program's hooks call with; none when the start has none.
     *
     * @return Option<string>
     */
    public function hookToken(): Option
    {
        return Option::fromValue($this->environment[self::TOKEN_VARIABLE] ?? null);
    }
}
