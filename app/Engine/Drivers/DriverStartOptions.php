<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Docker\Concerns\MergesEnvironment;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a driver starts with: the account it runs on, its model, its working directory, and the provider session it
 * resumes or the new session id it opens.
 */
final readonly class DriverStartOptions
{
    use MergesEnvironment;

    /**
     * The environment variable that holds the token the driver's hooks call with.
     */
    public const string TOKEN_VARIABLE = 'JOURNAL_TOKEN';

    /**
     * The folder holding the journal's published instructions, which the driver reads in place of the project's own
     * instruction files; none to leave the driver the project's files.
     *
     * @var Option<string>
     */
    public Option $instructionsFolder;

    /**
     * The receipt of the image the driver's container runs on; none for a start that leaves it to the provider image.
     *
     * @var Option<DriverImageData>
     */
    public Option $driverImage;

    /**
     * Whether this start attempts to resume a conversation on a different image.
     */
    public bool $isMovingSession;

    /**
     * @param  string  $actorId
     * @param  Option<DriverEffort>  $effort  how hard the model thinks, such as high; none for the driver's own
     * @param  string  $workingFolder
     * @param  Option<string>  $resumedSessionId
     * @param  string  $newSessionId
     * @param  EnvironmentVariableBag  $environment  what the driver finds in its environment, such as its hook token
     * @param  Option<string>  $accountId  the account whose login the driver runs with; none for none
     * @param  DriverModel  $model
     * @param  list<Mount>  $mounts  folders the driver's container holds besides its own
     * @param  int  $compactWindow  how many tokens its context holds before it is compacted; 0 leaves it to the driver
     * @param  Option<int>  $contextWindow  the tokens the context of the model holds; none while no turn reported it
     * @param  bool  $hasDriverTools  whether the driver has its own tools that change files and run commands
     * @param  bool  $hasWebTools  whether the driver has its own tools that open web pages
     */
    public function __construct(
        public string $actorId,
        public DriverModel $model,
        public string $workingFolder,
        public string $newSessionId,
        public EnvironmentVariableBag $environment = new EnvironmentVariableBag(),
        public array $mounts = [],
        public bool $hasDriverTools = true,
        public int $compactWindow = 0,
        public Option $accountId = new None(),
        public Option $effort = new None(),
        public Option $resumedSessionId = new None(),
        public Option $contextWindow = new None(),
        public bool $hasWebTools = true,
    ) {
        $this->instructionsFolder = None::create();
        $this->driverImage = None::create();
        $this->isMovingSession = false;
    }

    /**
     * The same start on the image of the receipt.
     */
    public function withDriverImage(DriverImageData $receipt): self
    {
        return clone ($this, ['driverImage' => new Some($receipt)]);
    }

    /**
     * The same start attempting to move the conversation to the image it names.
     */
    public function movingSession(): self
    {
        return clone ($this, ['isMovingSession' => true]);
    }

    /**
     * The same start with the journal's published instructions in the folder.
     */
    public function withInstructions(string $folder): self
    {
        return clone ($this, ['instructionsFolder' => new Some($folder)]);
    }

    /**
     * The driver to start with these arguments, for the actor and the account of this start, in its folder.
     *
     * @param  string  $executable
     * @param  list<string>  $arguments
     * @return DriverProcessOptions
     */
    public function processStart(string $executable, array $arguments): DriverProcessOptions
    {
        $start = new DriverProcessOptions(
            $this->actorId,
            $executable,
            $arguments,
            $this->workingFolder,
            $this->environment,
            $this->mounts,
            $this->accountId,
        );

        foreach ($this->driverImage as $receipt) {
            $start = $start->withDriverImage($receipt);
        }

        foreach ($this->instructionsFolder as $folder) {
            return $start->withInstructions($folder);
        }

        return $start;
    }

    /**
     * The token the driver's hooks call with; none when the start has none.
     *
     * @return Option<string>
     */
    public function hookToken(): Option
    {
        return $this->environment->valueOf(self::TOKEN_VARIABLE);
    }

    /**
     * The prompt with the line that names the commands of the image in front of it; the prompt as it came for a turn on no
     * image.
     */
    public function promptWithCommands(string $prompt): string
    {
        foreach ($this->driverImage as $image) {
            $names = $image->commands;

            sort($names);

            return self::commandsPrompt($names).PHP_EOL.PHP_EOL.$prompt;
        }

        return $prompt;
    }

    /**
     * The line that names the commands, or says there are none.
     *
     * @param  list<string>  $names
     * @return string
     */
    private static function commandsPrompt(array $names): string
    {
        if ($names === []) {
            return __('core.prompts.no_commands');
        }

        return __('core.prompts.commands_available', ['names' => implode(', ', $names)]);
    }
}
