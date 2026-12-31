<?php

declare(strict_types=1);

namespace Domain\Screenshots\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Utils\Contracts\SharedSignals;
use Domain\Screenshots\Support\PageCamera;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes the pictures of a run on the worker for checks, and signals that they are there.
 */
final class TakeScreenshots implements Job, ShouldQueue
{
    /**
     * The seconds the signal stays for a call that comes later.
     */
    private const int SIGNAL_SECONDS = 60;

    public string $connection = 'checks';

    public int $tries = 1;

    public int $timeout = 120;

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

    /**
     * The signal the run ends with.
     */
    public static function signalOf(string $run): string
    {
        return "screenshots.done:{$run}";
    }

    /**
     * Takes them and signals the call that waits.
     */
    public function handle(PageCamera $camera, SharedSignals $signals): void
    {
        $camera->shoot($this->run, $this->names, $this->imageId, $this->actorId, $this->networkOf);

        $signals->ring(self::signalOf($this->run), self::SIGNAL_SECONDS);
    }
}
