<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Drivers\JsonLinesRun;
use App\Engine\Drivers\Enums\DriverOutputType;

/**
 * One running Claude in stream-json mode: it writes user messages and control requests as JSON lines and reads the
 * answers until each turn's result.
 */
final class StreamJsonRun extends JsonLinesRun
{
    private string $sessionId = '';

    /**
     * Asks the program to initialize and reads until it answers.
     */
    public function initialize(string $sessionId): void
    {
        $this->sessionId = $sessionId;
        $this->writeJson(self::controlRequest('initialize'));
        $this->readUntil('control_response');
    }

    public function send(string $prompt): void
    {
        $message = [
            'role' => 'user',
            'content' => $prompt,
        ];

        $this->writeJson(['type' => 'user', 'session_id' => '', 'parent_tool_use_id' => null, 'message' => $message]);
        $this->readUntil('result');
    }

    public function sessionId(): string
    {
        return $this->sessionId;
    }

    /**
     * Reads lines, delivering the assistant's text and the turn's result, until a line of this type or the end.
     */
    private function readUntil(string $type): void
    {
        foreach ($this->linesUntil($type) as $line) {
            match ($line->text('type')) {
                'assistant' => $this->deliverText($line),
                'result' => $this->deliverResult($line),
                default => null,
            };
        }
    }

    /**
     * Reads the program's JSON lines until one of the given type comes, then stops.
     *
     * @return iterable<JsonLine>
     */
    private function linesUntil(string $type): iterable
    {
        while (true) {
            $line = $this->readJson();

            if ($line->isEmpty()) {
                return;
            }

            yield $line->get();

            if ($line->get()->text('type') === $type) {
                return;
            }
        }
    }

    /**
     * Delivers the text blocks of an assistant line as output.
     */
    private function deliverText(JsonLine $line): void
    {
        foreach ($line->lines('message', 'content') as $block) {
            if ($block->text('type') === 'text') {
                $this->deliver(DriverOutputType::Text, $block->text('text'));
            }
        }
    }

    /**
     * Delivers the result line as the turn's completed or failed output.
     */
    private function deliverResult(JsonLine $line): void
    {
        $type = $line->isTrue('is_error') ? DriverOutputType::TurnFailed : DriverOutputType::TurnCompleted;

        $this->deliver($type, $line->text('result'));
    }

    /**
     * Gives a control request of the given subtype.
     *
     * @return array<string, mixed>
     */
    private static function controlRequest(string $subtype): array
    {
        return [
            'type' => 'control_request',
            'request_id' => $subtype,
            'request' => ['subtype' => $subtype],
        ];
    }
}
