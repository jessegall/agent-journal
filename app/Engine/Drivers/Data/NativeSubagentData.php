<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A native child the driver reported starting or stopping, in the order the run received its hook calls.
 */
final class NativeSubagentData extends JournalData
{
    /**
     * @param  string  $key  the digest of the driver, the driver's session and the child, the same at its start and stop
     * @param  string  $sessionDigest  the digest of the driver's own session the child runs in
     * @param  string  $occurrence  the child's own identity in the driver
     * @param  int  $sequence  the number of the run's hook call that reported it
     * @param  bool  $isStarted  whether it reported the start rather than the stop
     * @param  Option<string>  $name  what the child is to do, or the kind of child the driver named, such as general-purpose; none for neither
     * @param  Option<string>  $model  the model it was asked to run on; none when it runs on that of its parent
     */
    public function __construct(
        public readonly string $key,
        public readonly string $sessionDigest,
        public readonly string $occurrence,
        public readonly int $sequence,
        public readonly bool $isStarted,
        public readonly Option $name,
        public readonly Option $model = new None(),
    ) {}
}
