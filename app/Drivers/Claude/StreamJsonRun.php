<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;

/**
 * One running Claude in stream-json mode: it writes user messages and control requests as JSON lines and reads the
 * answers until each turn's result.
 */
final class StreamJsonRun implements RunningDriver
{
    private bool $hasEnded = false;

    public function __construct(
        private readonly ProgramConnection $connection,
        private readonly DriverEvents $events,
    ) {}

    /**
     * Asks the program to initialize and reads until it answers.
     */
    public function initialize(): void
    {
        $this->writeJson(['type' => 'control_request', 'request_id' => 'initialize', 'request' => ['subtype' => 'initialize']]);
        $this->readUntil('control_response');
    }

    public function send(string $prompt): void
    {
        $message = ['role' => 'user', 'content' => $prompt];
        $this->writeJson(['type' => 'user', 'session_id' => '', 'parent_tool_use_id' => null, 'message' => $message]);
        $this->readUntil('result');
    }

    public function stop(): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->writeJson(['type' => 'control_request', 'request_id' => 'interrupt', 'request' => ['subtype' => 'interrupt']]);
        $this->connection->close();
        $this->end(DriverExitReason::Stopped);
    }

    /**
     * Reads lines, delivering the assistant's text, until a line of this type; the program's end on the way ends the run.
     */
    private function readUntil(string $type): void
    {
        while (true) {
            $line = $this->connection->readLine();

            if ($line->isEmpty()) {
                $this->end(DriverExitReason::Finished);

                return;
            }

            $message = json_decode($line->get(), true, flags: JSON_THROW_ON_ERROR);
            $this->deliver($message);

            if (($message['type'] ?? '') === $type) {
                return;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function deliver(array $message): void
    {
        match ($message['type'] ?? '') {
            'assistant' => $this->deliverText($message),
            'result' => $this->deliverResult($message),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function deliverText(array $message): void
    {
        $blocks = $message['message']['content'] ?? [];
        $texts = array_column(array_filter($blocks, static fn (array $block): bool => ($block['type'] ?? '') === 'text'), 'text');

        foreach ($texts as $text) {
            $this->events->output(new DriverOutput(DriverOutputType::Text, $text));
        }
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function deliverResult(array $message): void
    {
        $type = ($message['is_error'] ?? false) === true ? DriverOutputType::TurnFailed : DriverOutputType::TurnCompleted;
        $text = (string) ($message['result'] ?? '');

        $this->events->output(new DriverOutput($type, $text));
    }

    private function end(DriverExitReason $reason): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->hasEnded = true;
        $this->events->ended(new DriverExit($reason));
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function writeJson(array $value): void
    {
        $line = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->connection->write($line);
    }
}
