<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLinesRun;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\Some;
use Generator;
use Override;

/**
 * One running Claude in stream-json mode: it writes user messages and control requests as JSON lines and reads the
 * answers until each turn's result.
 */
final class StreamJsonRun extends JsonLinesRun
{
    /**
     * Requests the program's initialization and reads until it answers.
     */
    public function initialize(string $sessionId): void
    {
        $this->sessionId = Some::create($sessionId);

        $this->writeJson(StreamJsonRequest::initialize());

        $this->readUntil(StreamJsonEventType::ControlResponse);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $prompt, PromptDelivery $delivery): void
    {
        $delivery->transfer(function () use ($prompt): PromptOutcome {
            $this->writeJson(StreamJsonRequest::prompt($prompt));

            return PromptOutcome::Taken;
        });

        $this->readUntil(StreamJsonEventType::Result);
    }

    /**
     * Reads events, delivering the assistant's text and the turn's result, until one of this type or the end.
     */
    private function readUntil(StreamJsonEventType $type): void
    {
        foreach ($this->eventsUntil($type) as $event) {
            if ($event->isAssistant()) {
                $this->deliverTexts($event);
            }

            if ($event->isResult()) {
                $this->deliverResult($event);
            }
        }
    }

    /**
     * Reads the program's events until one of the given type comes, then stops.
     *
     * @param  StreamJsonEventType  $type
     * @return Generator<mixed, StreamJsonEvent>
     */
    private function eventsUntil(StreamJsonEventType $type): Generator
    {
        while (true) {
            $line = $this->readJson();

            if ($line->isEmpty()) {
                return;
            }

            $event = StreamJsonEvent::of($line->get());

            yield $event;

            if ($event->ends($type)) {
                return;
            }
        }
    }

    /**
     * Delivers the text blocks of an assistant event as output.
     */
    private function deliverTexts(StreamJsonEvent $event): void
    {
        foreach ($event->assistantTexts() as $text) {
            $this->deliver(DriverOutputType::Text, new Some($text));
        }
    }

    /**
     * Delivers the result event as the turn's completed or failed output.
     */
    private function deliverResult(StreamJsonEvent $event): void
    {
        $type = $event->isError() ? DriverOutputType::TurnFailed : DriverOutputType::TurnCompleted;

        $this->notifyTokens($event->usedTokens());

        $this->deliver($type, $event->resultText());
    }
}
