<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;

/**
 * What a run of an actor's program is about, the hash of its token, its driver and kind, and the folder it works in.
 */
final class CreateDriverRunData extends JournalDto
{
    /**
     * @param  string  $subject
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     * @param  Option<string>  $workingFolder  the root of the project the program works in, when it is known
     * @param  Option<ProgramImageData>  $programImage  the image the run's container runs on
     * @param  Option<string>  $folderKey  what the source of the working folder calls it
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $tokenHash,
        public readonly string $driver,
        public readonly DriverRunType $type,
        public readonly Option $workingFolder,
        public readonly Option $programImage,
        public readonly Option $folderKey,
    ) {}
}
