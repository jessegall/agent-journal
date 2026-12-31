<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\ContainerStart;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Optional;
use stdClass;

/**
 * The body of a container create request, in the Engine API's names.
 */
final class ContainerConfigData extends JournalData
{
    /**
     * @param  string  $image
     * @param  list<string>  $command
     * @param  list<string>  $environment  each variable as NAME=value
     * @param  stdClass  $labels  an object, so no labels still go out as {}
     * @param  string  $workingFolder
     * @param  HostConfigData  $hostConfig
     * @param  string|Optional  $user
     * @param  list<string>|Optional  $entrypoint
     */
    public function __construct(
        #[MapOutputName('Image')]
        public readonly string $image,
        #[MapOutputName('Cmd')]
        public readonly array $command,
        #[MapOutputName('Env')]
        public readonly array $environment,
        #[MapOutputName('Labels')]
        public readonly stdClass $labels,
        #[MapOutputName('WorkingDir')]
        public readonly string $workingFolder,
        #[MapOutputName('HostConfig')]
        public readonly HostConfigData $hostConfig,
        #[MapOutputName('User')]
        public readonly string|Optional $user = new Optional(),
        #[MapOutputName('Entrypoint')]
        public readonly array|Optional $entrypoint = new Optional(),
    ) {}

    /**
     * The configuration Docker creates a container from for the start.
     */
    public static function fromStart(ContainerStart $start): self
    {
        $labels = (object) $start->labels;
        $workingFolder = (string) $start->workingFolder->getOrElse(null);

        return new self(
            $start->image,
            $start->command,
            $start->environmentEntries(),
            $labels,
            $workingFolder,
            HostConfigData::fromStart($start),
            $start->user->getOrCall(Optional::create(...)),
            $start->entrypoint->getOrCall(Optional::create(...)),
        );
    }
}
