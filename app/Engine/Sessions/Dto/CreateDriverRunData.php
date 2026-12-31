<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;

/**
 * What a run of an actor's driver is about, the hash of its token, its driver and kind, and the folder it works in.
 */
final class CreateDriverRunData extends JournalDto
{
    /**
     * @param  string  $subject
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     * @param  Option<string>  $workingFolder  the root of the project the driver works in, when it is known
     * @param  Option<DriverImageData>  $driverImage  the image the run's container runs on
     * @param  Option<string>  $folderKey  what the source of the working folder calls it
     * @param  list<string>  $addedSubjects  what the turn counts for beside its subject, from its start
     * @param  Option<string>  $executionHost
     * @param  bool  $isGuarded  whether its tools are answered without PHP also while no card holds
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $tokenHash,
        public readonly string $driver,
        public readonly DriverRunType $type,
        public readonly Option $workingFolder,
        public readonly Option $driverImage,
        public readonly Option $folderKey,
        public readonly array $addedSubjects = [],
        public readonly Option $executionHost = new None(),
        public readonly bool $isGuarded = false,
    ) {}
}
