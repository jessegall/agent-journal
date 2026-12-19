<?php

declare(strict_types=1);

namespace App\Engine\Shell\Signals;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Segments\ShellSegmentTokenValidator;
use App\Engine\Shell\Signals\Dto\ReceivedSignal;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Records the signals agents' commands add to the signals Redis.
 */
final readonly class SignalListener
{
    public function __construct(
        private SignalStream $signals,
        private ShellSegmentTokenValidator $tokens,
        private CommandBus $commands,
        private ExceptionHandler $exceptions,
    ) {}

    /**
     * Opens the connection to the signals Redis.
     */
    public function connect(): void
    {
        $this->signals->connect();
    }

    /**
     * Waits for the next signals and records each; one that cannot be recorded is reported and left out.
     */
    public function listen(): void
    {
        foreach ($this->signals->read() as $id => $fields) {
            try {
                $this->record($id, $fields);
            } catch (Throwable $failure) {
                $this->exceptions->report($failure);
            }
        }
    }

    /**
     * Records the signal when its token may report about its segment; the id starts with the moment Redis received it.
     *
     * @param  string  $id
     * @param  array<string, string>  $fields
     * @return void
     */
    private function record(string $id, array $fields): void
    {
        $signal = ReceivedSignal::validateAndCreate([
            ...$fields,
            'at' => (int) $id / 1000,
        ]);

        if (! $this->tokens->accepts($signal->segment, $signal->token)) {
            return;
        }

        $data = RecordShellSegmentSignalData::new($signal->signal, $signal->at, $signal->exitCode);

        $this->commands->dispatch(new RecordShellSegmentSignalCommand($signal->segment, $data));
    }
}
