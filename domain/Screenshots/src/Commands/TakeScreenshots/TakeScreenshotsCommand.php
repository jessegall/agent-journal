<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\TakeScreenshots;

use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Has the pictures of a prepared run taken.
 *
 * @extends Command<void>
 */
final readonly class TakeScreenshotsCommand extends Command
{
    /**
     * @param  string  $run
     * @param  list<string>  $names
     * @param  string  $imageId
     * @param  string  $actorId
     * @param  Option<string>  $networkOf
     */
    public function __construct(
        public string $run,
        public array $names,
        public string $imageId,
        public string $actorId,
        public Option $networkOf = new None(),
    ) {}
}
