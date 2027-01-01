<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What the proxy of the demos is told of an address: where a visit goes without a grant, and what a grant reaches now.
 */
final class DemoRoute extends JournalDto
{
    /**
     * @param  Option<string>  $launch
     * @param  list<string>  $cookies
     * @param  Option<string>  $socket
     * @param  Option<string>  $demoId
     * @param  Option<int>  $runNumber
     */
    public function __construct(
        public readonly Option $launch = new None(),
        public readonly array $cookies = [],
        public readonly Option $socket = new None(),
        public readonly Option $demoId = new None(),
        public readonly Option $runNumber = new None(),
    ) {}
}
