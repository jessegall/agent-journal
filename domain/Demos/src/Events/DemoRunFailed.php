<?php

declare(strict_types=1);

namespace Domain\Demos\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Demos\Enums\DemoFailure;

/**
 * A run of a demo failed; its maker is told.
 */
final readonly class DemoRunFailed implements BusMessage
{
    /**
     * @param  string  $demoId
     * @param  string  $actorId  who made the demo
     * @param  string  $name
     * @param  int  $port
     * @param  DemoFailure  $failure
     * @param  Option<string>  $detail  the protection a machine does not give
     * @param  Option<string>  $output  the last lines the app printed
     */
    public function __construct(
        public string $demoId,
        public string $actorId,
        public string $name,
        public int $port,
        public DemoFailure $failure,
        public Option $detail = new None(),
        public Option $output = new None(),
    ) {}
}
