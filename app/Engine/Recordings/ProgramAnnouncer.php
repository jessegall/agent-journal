<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Recordings\Dto\Recording;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Notes a program that stays on when it starts, and forgets it when it ends. One that runs a single piece of work, such
 * as a turn of an agent, is never noted.
 */
final readonly class ProgramAnnouncer
{
    /**
     * The commands that run until they are stopped and start anew with the queue workers.
     */
    private const array STAYING = [
        'queue:work',
        'journal:handle-hook-events',
        'journal:run-background',
        'journal:listen-signals',
    ];

    /**
     * What a worker that runs one job is started with.
     */
    private const string ONCE = '--once';

    /**
     * The app itself. All its workers start anew together, so it counts as one.
     */
    private const string APP = 'app';

    public function __construct(private Application $app, private RecordedPrograms $programs) {}

    /**
     * Notes this program with the recording it takes part in: the app at once, and a command once it is known which.
     *
     * @param  Dispatcher  $events
     * @param  Option<Recording>  $recording
     */
    public function announce(Dispatcher $events, Option $recording = new None()): void
    {
        $id = $recording->map(static fn (Recording $running): string => $running->id)->getOrElse('');

        if (! $this->app->runningInConsole()) {
            $this->note(self::APP, $id);

            return;
        }

        $events->listen(CommandStarting::class, function (CommandStarting $command) use ($id): void {
            if (self::staysOn($command->input, Option::fromValue($command->command))) {
                $this->note(self::nameOf($command->input), $id);
            }
        });

        $events->listen(CommandFinished::class, function (CommandFinished $command): void {
            if (self::staysOn($command->input, Option::fromValue($command->command))) {
                rescue(fn () => $this->programs->forget([self::nameOf($command->input)]), report: false);
            }
        });
    }

    /**
     * Notes the program; without a Redis it goes on unnoted.
     */
    private function note(string $program, string $recordingId): void
    {
        rescue(fn () => $this->programs->add($program, $recordingId), report: false);
    }

    /**
     * Whether the command runs until it is stopped.
     *
     * @param  InputInterface  $input
     * @param  Option<string>  $command  the name of the command
     * @return bool
     */
    private static function staysOn(InputInterface $input, Option $command = new None()): bool
    {
        $isStaying = $command->filter(static fn (string $name): bool => in_array($name, self::STAYING, true))->isDefined();

        return $isStaying && ! $input->hasParameterOption(self::ONCE);
    }

    /**
     * The command with what it was given, and the container it runs in, as several may run the same one.
     */
    private static function nameOf(InputInterface $input): string
    {
        $host = gethostname();

        // The number of the process that started it is another one each time.
        $given = preg_replace("/ --parent='?\d+'?/", '', (string) $input);

        return "{$given} in {$host}";
    }
}
