<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Options\None;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Settings\AppEnvironment;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;

/**
 * Has a program that starts during a recording take part in it. Without one it puts nothing in place, so no command and
 * no event does any work for it.
 */
final readonly class RecordingInstaller
{
    public function __construct(
        private Application $app,
        private AppEnvironment $environment,
        private RecordingSwitch $recordings,
        private ProgramAnnouncer $programs,
    ) {}

    /**
     * Takes part in the recording that runs, and notes the program when it stays on. Only a journal in development does
     * so, once for each program; without a Redis, as while an image is built, there is none.
     */
    public function installRunning(): void
    {
        if (! $this->environment->isDevelopment()) {
            return;
        }

        $running = rescue($this->recordings->running(...), new None(), report: false);

        $this->programs->announce($this->app->make(Dispatcher::class), $running);

        foreach ($running as $recording) {
            $this->install($recording);
        }
    }

    /**
     * Records every command and event of this program from now on.
     */
    public function install(Recording $recording): void
    {
        $values = ['recording' => $recording];

        $this->app->scoped(
            MessageRecorder::class,
            static fn (Container $app): RunningRecorder => $app->make(RunningRecorder::class, $values),
        );

        $events = $this->app->make(Dispatcher::class);

        ChainFollower::listenOn($events);

        Event::swap(new RecordedEvents($events));
    }
}
