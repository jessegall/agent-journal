<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A driver to start: its name, its arguments in order, the folder it runs in and the account it runs on.
 */
final readonly class DriverProcessOptions
{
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
     * The arguments as far as the agent's next turn has the same, of a driver that takes one turn after the other and so
     * may stay open between them; none for one that ends with its turn.
     *
     * @var Option<list<string>>
     */
    public Option $lastingArguments;

    /**
     * The text of the settings the driver reads from a file of its run; none for one that takes them all as arguments.
     *
     * @var Option<string>
     */
    public Option $settings;

    /**
     * @param  string  $actorId
     * @param  string  $driver
     * @param  list<string>  $arguments
     * @param  string  $workingFolder
     * @param  EnvironmentVariableBag  $environment
     * @param  Option<string>  $accountId  the account whose login the driver runs with; none for none
     * @param  list<Mount>  $mounts  folders the driver's container holds besides its own
     */
    public function __construct(
        public string $actorId,
        public string $driver,
        public array $arguments,
        public string $workingFolder,
        public EnvironmentVariableBag $environment = new EnvironmentVariableBag(),
        public array $mounts = [],
        public Option $accountId = new None(),
    ) {
        $this->instructionsFolder = None::create();
        $this->driverImage = None::create();
        $this->lastingArguments = None::create();
        $this->settings = None::create();
    }

    /**
     * The token the driver's hooks call with; none when the start has none.
     *
     * @return Option<string>
     */
    public function hookToken(): Option
    {
        return $this->environment->valueOf(DriverStartOptions::TOKEN_VARIABLE);
    }

    /**
     * The same start on the image of the receipt.
     */
    public function withDriverImage(DriverImageData $receipt): self
    {
        return clone ($this, ['driverImage' => new Some($receipt)]);
    }

    /**
     * The same start of a driver that may stay open for the agent's next turn, which has these arguments the same.
     *
     * @param  list<string>  $arguments
     * @return self
     */
    public function stayingOpen(array $arguments): self
    {
        return clone ($this, ['lastingArguments' => new Some($arguments)]);
    }

    /**
     * The same start with the settings for the file of its run.
     *
     * @param  Option<string>  $settings
     * @return self
     */
    public function withSettings(Option $settings): self
    {
        return clone ($this, ['settings' => $settings]);
    }

    /**
     * The same start with the journal's published instructions in the folder.
     */
    public function withInstructions(string $folder): self
    {
        return clone ($this, ['instructionsFolder' => new Some($folder)]);
    }
}
