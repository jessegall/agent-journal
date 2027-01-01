<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLinesRun;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Drivers\Exceptions\SignInRefusedByDriver;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * One running Codex app server: it opens or resumes a thread, starts a turn for each prompt and reads until the turn
 * completes, and interrupts the last turn to stop.
 */
final class AppServerRun extends JsonLinesRun
{
    /**
     * The tokens the thread had used at its last report; a report that repeats it adds nothing.
     */
    private int $threadTokens = 0;

    /**
     * Whether words came in for the text the driver writes now.
     */
    private bool $hasWords = false;

    /**
     * Why the driver refused to open or resume the thread, in its own words.
     *
     * @var Option<string>
     */
    private Option $threadError;

    /**
     * Introduces the journal, then opens a new thread or resumes the start's one; whether the driver did.
     */
    public function initialize(DriverStartOptions $start): bool
    {
        $this->writeJson(AppServerRequest::initialize());
        $this->responseTo(AppServerRequest::INITIALIZE_ID);

        $this->writeJson(AppServerRequest::initialized());

        $this->writeJson($this->threadRequestOf($start));

        $thread = $this->responseTo(AppServerRequest::THREAD_ID);

        $this->assertSignedIn($thread);

        $this->sessionId = $thread->threadId();
        $this->threadError = $thread->requestError();

        $thread->runningModel()->forAll($this->events->nameModel(...));

        return $this->sessionId->isDefined();
    }

    /**
     * Why the driver refused the thread; none when it took it up or gave no reason.
     *
     * @return Option<string>
     */
    public function threadError(): Option
    {
        return $this->threadError;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $prompt, PromptDelivery $delivery): void
    {
        $outcome = $delivery->transfer(fn (): PromptOutcome => $this->startTurn($prompt));

        if ($outcome->is(PromptOutcome::Refused)) {
            $this->deliver(DriverOutputType::TurnFailed);
        }

        if ($outcome->is(PromptOutcome::Taken)) {
            $this->readTurn();
        }
    }

    /**
     * Requests a turn on the prompt, and reads whether the driver started one.
     */
    private function startTurn(string $prompt): PromptOutcome
    {
        $this->writeJson(AppServerRequest::startTurn($this->sessionId(), $prompt));

        $answer = $this->responseTo(AppServerRequest::TURN_ID);

        $this->assertSignedIn($answer);

        return $answer->promptOutcome();
    }

    /**
     * Stops the run when Codex refused the request for its sign-in.
     *
     * @param  AppServerMessage  $answer
     * @return void
     *
     * @throws SignInRefusedByDriver
     */
    private function assertSignedIn(AppServerMessage $answer): void
    {
        foreach ($answer->refusedSignInRequest() as $words) {
            $this->stop();

            throw new SignInRefusedByDriver($words);
        }
    }

    /**
     * Gives the request that resumes the start's thread, or opens a new one.
     *
     * @param  DriverStartOptions  $start
     * @return array<string, mixed>
     */
    private function threadRequestOf(DriverStartOptions $start): array
    {
        $resumed = $start->resumedSessionId->map(AppServerRequest::resumeThread(?, $start));

        return $resumed->getOrCall(static fn (): array => AppServerRequest::startThread($start));
    }

    /**
     * The answer to the request with this id; an empty message once the driver has ended.
     */
    private function responseTo(string $id): AppServerMessage
    {
        while (true) {
            $line = $this->readJson();

            if ($line->isEmpty()) {
                return AppServerMessage::empty();
            }

            $message = AppServerMessage::of($line->get());

            if ($message->isResponseTo($id)) {
                return $message;
            }
        }
    }

    /**
     * Reads a turn's messages, delivering each finished agent message, until the turn completes or the driver ends.
     */
    private function readTurn(): void
    {
        $lastText = None::create();

        $this->events->patience()->expectAnswer();

        while (true) {
            $read = $this->readJson();

            if ($read->isEmpty()) {
                return;
            }

            $message = AppServerMessage::of($read->get());

            // What a native agent writes and where it ends is not the turn of the agent itself.
            if ($message->isOfOtherThread($this->sessionId())) {
                continue;
            }

            $message->runningModel()->forAll($this->events->nameModel(...));

            $this->followProvider($message);

            if ($message->isTokenUsage()) {
                $this->notifyThreadTokens($message);

                $message->contextUsage()->forAll($this->events->fillContext(...));
            }

            if ($message->isUsageLimits()) {
                $message->subscription()->forAll($this->events->nameSubscription(...));

                $this->events->addUsageLimits($message->usageLimits());
            }

            $this->passOnWords($message);

            $message->toolFailure()->forAll($this->events->failTool(...));

            if ($message->isAgentMessage()) {
                $this->events->finishText();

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
     * Takes up from the message whether the provider answers the turn.
     */
    private function followProvider(AppServerMessage $message): void
    {
        $patience = $this->events->patience();

        $message->refusal()->forAll($patience->refuse(...));

        if ($message->isWork()) {
            $patience->work();
        } elseif ($message->isAnswer()) {
            $patience->answer();
        } elseif ($message->isToolEnd()) {
            $patience->expectAnswer();
        }

        if ($message->isTurnCompleted()) {
            $message->turnTrouble()->forAll($patience->giveUp(...));
        }
    }

    /**
     * Passes on what the driver is writing: the start of a text, its next words, or the end of a thought. The end gives the
     * whole thought when none of its words came before.
     */
    private function passOnWords(AppServerMessage $message): void
    {
        foreach ($message->startedText() as $type) {
            $this->hasWords = false;

            $this->events->startText($type);
        }

        foreach ($message->addedWords() as $words) {
            $this->hasWords = true;

            $this->events->addWords($words);
        }

        foreach ($message->finishedThought() as $thought) {
            if (! $this->hasWords && Option::fromValue($thought)->isDefined()) {
                $this->events->addWords($thought);
            }

            $this->events->finishText();
        }
    }

    /**
     * Reports the tokens of the thread's last model request, once for each time its total grew.
     */
    private function notifyThreadTokens(AppServerMessage $message): void
    {
        $threadTokens = $message->threadTokens();

        $isRepeated = $threadTokens <= $this->threadTokens;

        if ($isRepeated) {
            return;
        }

        $this->threadTokens = $threadTokens;

        $this->notifyTokens($message->lastTokens());
    }

    /**
     * Delivers the turn's end as completed or failed, with the last text.
     *
     * @param  AppServerMessage  $message
     * @param  Option<string>  $lastText
     * @return void
     */
    private function endTurn(AppServerMessage $message, Option $lastText = new None()): void
    {
        if ($message->isTurnSuccessful()) {
            $this->deliver(DriverOutputType::TurnCompleted, $lastText);

            return;
        }

        $type = $message->isSignInRefused() ? DriverOutputType::SignInRefused : DriverOutputType::TurnFailed;

        $this->deliver($type, $message->turnError());
    }
}
