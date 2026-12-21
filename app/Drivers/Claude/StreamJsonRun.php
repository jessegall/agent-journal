<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLinesRun;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * The name of the control request that starts the driver, and the id its answer carries.
     */
    private const string INITIALIZE = 'initialize';

    /**
     * Requests the driver's initialization and reads until it answers.
     */
    public function initialize(string $sessionId): void
    {
        $this->sessionId = Some::create($sessionId);

        $this->writeJson(self::initializeRequest());

        $this->readUntil(StreamJsonEventType::ControlResponse);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $prompt, PromptDelivery $delivery): void
    {
        $delivery->transfer(function () use ($prompt): PromptOutcome {
            $this->writeJson(self::promptRequest($prompt));

            return PromptOutcome::Taken;
        });

        $this->readUntil(StreamJsonEventType::Result);
    }

    /**
     * The control request that makes the driver initialize.
     *
     * @return array<string, mixed>
     */
    private static function initializeRequest(): array
    {
        return [
            'type' => 'control_request',
            'request_id' => self::INITIALIZE,
            'request' => ['subtype' => self::INITIALIZE],
        ];
    }

    /**
     * The user message that carries a prompt.
     *
     * @param  string  $prompt
     * @return array<string, mixed>
     */
    private static function promptRequest(string $prompt): array
    {
        $message = [
            'role' => 'user',
            'content' => $prompt,
        ];

        return [
            'type' => 'user',
            'parent_tool_use_id' => null,
            'message' => $message,
        ];
    }

    /**
     * Reads events, delivering the assistant's text and the turn's result, until one of this type or the end.
     */
    private function readUntil(StreamJsonEventType $type): void
    {
        $newestMessage = None::create();

        foreach ($this->eventsUntil($type) as $event) {
            if ($event->isWriting()) {
                $this->passOn($event);
            }

            if ($event->is(StreamJsonEventType::ControlResponse)) {
                $event->subscription()->forAll($this->events->nameSubscription(...));
            }

            if ($event->is(StreamJsonEventType::RateLimit)) {
                $this->events->addUsageLimits($event->usageLimits());
            }

            if ($event->isAgentSpeaking()) {
                $newestMessage = new Some($event);
            }

            if ($event->isAssistant()) {
                $this->deliverTexts($event);
            }

            if ($event->isResult()) {
                $this->deliverResult($event, $newestMessage);
            }
        }
    }

    /**
     * Reads the driver's events until one of the given type comes, then stops.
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
     * Passes on what the agent is writing: the start of a text, its next words or its end.
     */
    private function passOn(StreamJsonEvent $event): void
    {
        $event->startedText()->forAll($this->events->startText(...));

        $event->addedWords()->forAll($this->events->addWords(...));

        if ($event->finishesText()) {
            $this->events->finishText();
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
     * Delivers the result event as the turn's completed or failed output, with what the turn used.
     *
     * @param  StreamJsonEvent  $event
     * @param  Option<StreamJsonEvent>  $newestMessage  what the agent said last in the turn
     * @return void
     */
    private function deliverResult(StreamJsonEvent $event, Option $newestMessage = new None()): void
    {
        $type = $event->isError() ? DriverOutputType::TurnFailed : DriverOutputType::TurnCompleted;

        $this->notifyTokens($event->usedTokens());

        $newestMessage
            ->flatMap(static fn (StreamJsonEvent $message): Option => $message->contextPercentIn($event))
            ->forAll($this->events->fillContext(...));

        $newestMessage
            ->flatMap(static fn (StreamJsonEvent $message): Option => $message->contextWindowIn($event))
            ->forAll($this->events->sizeContext(...));

        $this->deliver($type, $event->resultText());
    }
}
