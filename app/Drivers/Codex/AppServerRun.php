<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLinesRun;
use App\Engine\Drivers\DriverStart;
use App\Engine\Drivers\Enums\DriverOutputType;

/**
 * One running Codex app server: it opens or resumes a thread, starts a turn for each prompt and reads until the turn
 * completes, and interrupts the last turn to stop.
 */
final class AppServerRun extends JsonLinesRun
{
    private string $threadId = '';

    /**
     * Introduces the journal, then opens a new thread or resumes the start's one.
     */
    public function initialize(DriverStart $start): void
    {
        $this->writeJson(AppServerRequest::initialize());
        $this->answerTo(AppServerRequest::INITIALIZE_ID);
        $this->writeJson(AppServerRequest::initialized());

        $this->writeJson($this->threadRequestOf($start));
        $this->threadId = $this->answerTo(AppServerRequest::THREAD_ID)->threadId();
    }

    public function send(string $prompt): void
    {
        $this->writeJson(AppServerRequest::startTurn($this->threadId, $prompt));
        $this->readTurn();
    }

    public function sessionId(): string
    {
        return $this->threadId;
    }

    /**
     * Gives the request that resumes the start's thread, or opens a new one.
     *
     * @return array<string, mixed>
     */
    private function threadRequestOf(DriverStart $start): array
    {
        $resumed = $start->resumedSessionId->map(AppServerRequest::resumeThread(...));

        return $resumed->getOrCall(static fn (): array => AppServerRequest::startThread($start));
    }

    /**
     * The answer to the request with this id; an empty message once the program has ended.
     */
    private function answerTo(string $id): AppServerMessage
    {
        while (true) {
            $line = $this->readJson();

            if ($line->isEmpty()) {
                return AppServerMessage::empty();
            }

            $message = AppServerMessage::of($line->get());

            if ($message->isAnswerTo($id)) {
                return $message;
            }
        }
    }

    /**
     * Reads a turn's messages, delivering each finished agent message, until the turn completes or the program ends.
     */
    private function readTurn(): void
    {
        $lastText = '';

        while (true) {
            $read = $this->readJson();

            if ($read->isEmpty()) {
                return;
            }

            $message = AppServerMessage::of($read->get());

            if ($message->isAgentMessage()) {
                $lastText = $message->agentText();
                $this->deliver(DriverOutputType::Text, $lastText);
            }

            if ($message->isTurnCompleted()) {
                $this->endTurn($message, $lastText);

                return;
            }
        }
    }

    /**
     * Delivers the turn's end as completed or failed, with the last text.
     */
    private function endTurn(AppServerMessage $message, string $lastText): void
    {
        $type = $message->isTurnSuccessful() ? DriverOutputType::TurnCompleted : DriverOutputType::TurnFailed;

        $this->deliver($type, $lastText);
    }
}
