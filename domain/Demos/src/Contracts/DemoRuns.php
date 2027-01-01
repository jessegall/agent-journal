<?php

declare(strict_types=1);

namespace Domain\Demos\Contracts;

use App\Engine\Options\Option;
use Domain\Demos\Support\RecordedDemoRuns;
use Illuminate\Container\Attributes\Bind;

/**
 * What serves a demo to a browser asks of its runs.
 */
#[Bind(RecordedDemoRuns::class)]
interface DemoRuns
{
    /**
     * The demo of the slug with its newest run; none when there is none or it was deleted.
     *
     * @param  string  $slug
     * @return Option<DemoRunContract>
     */
    public function findBySlug(string $slug): Option;

    /**
     * The demo of the host name with its newest run; none when there is none or it was deleted.
     *
     * @param  string  $hostName
     * @return Option<DemoRunContract>
     */
    public function findByHostName(string $hostName): Option;

    /**
     * Starts the demo for a visit; nothing happens unless it is made or stopped for being quiet or for memory.
     */
    public function wake(string $demoId): void;

    /**
     * Starts the demo because a manager asks, also after a stop by hand or a failure.
     */
    public function start(string $demoId): void;

    /**
     * Stops the demo by hand; only a start by a manager starts it again.
     */
    public function stop(string $demoId): void;

    /**
     * Keeps the run awake; call at the end of each app request and each minute while a stream stays open.
     */
    public function noteUse(string $demoId, int $runNumber): void;
}
