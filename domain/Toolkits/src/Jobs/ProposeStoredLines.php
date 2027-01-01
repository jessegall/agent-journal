<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Toolkits\Commands\ProposeStoredLines\ProposeStoredLinesCommand;
use Domain\Toolkits\Data\FrozenEntryData;

/**
 * Puts the lines of stored steps before the users, for an image that may not run them.
 */
final readonly class ProposeStoredLines implements Job
{
    /**
     * @param  string  $imageId
     * @param  array<string, int>  $versions  the version of each step, by its key
     */
    public function __construct(
        public string $imageId,
        public array $versions,
    ) {}

    /**
     * The job for the steps on the image.
     *
     * @param  string  $imageId
     * @param  list<FrozenEntryData>  $steps
     * @return self
     */
    public static function of(string $imageId, array $steps): self
    {
        $versions = [];

        foreach ($steps as $step) {
            $versions[$step->reference->key] = $step->reference->version;
        }

        return new self($imageId, $versions);
    }

    /**
     * Proposes each step.
     */
    public function handle(CommandBus $commands): void
    {
        foreach ($this->versions as $key => $version) {
            $commands->dispatch(new ProposeStoredLinesCommand($this->imageId, $key, $version));
        }
    }
}
