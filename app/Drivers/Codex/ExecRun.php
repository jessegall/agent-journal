<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A Codex session held across `codex exec` calls, which print their thread, messages and the turn's end as JSON
 * lines; the thread is Codex's own, learnt from the first call.
 */
final class ExecRun extends OneShotRun
{
    /**
     * The options every call takes after its model: no git checkout requested, and no approval or sandbox in the
     * agent's own container.
     */
    private const array OPTIONS = ['--skip-git-repo-check', '--dangerously-bypass-approvals-and-sandbox'];

    private const string PROMPT_FROM_INPUT = '-';

    /**
     * The text of the turn's last agent message; none before the turn's first.
     *
     * @var Option<string>
     */
    private Option $lastText;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function executable(): string
    {
        return CodexAccountProvider::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function argumentsFor(): array
    {
        $options = [
            '--json',
            '--model',
            $this->start->model->key(),
            ...self::OPTIONS,
        ];

        if ($this->sessionId->isEmpty()) {
            return [...RunSettings::PROFILE_ARGUMENTS, 'exec', ...$options, self::PROMPT_FROM_INPUT];
        }

        return [
            ...RunSettings::PROFILE_ARGUMENTS,
            'exec',
            'resume',
            ...$options,
            $this->sessionId(),
            self::PROMPT_FROM_INPUT,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function settings(): Option
    {
        return new Some(RunSettings::ofStart($this->start)->toToml());
    }

    /**
     * Reads the call's lines, delivering each agent message, until the turn ends, or the call does without reporting an
     * end.
     */
    #[Override]
    protected function readTurn(DriverConnection $connection): void
    {
        $this->lastText = None::create();

        $this->patience()->expectAnswer();

        foreach ($this->linesOf($connection) as $text) {
            $event = ExecEvent::fromText($text);

            $event->refusal()->forAll($this->patience()->refuse(...));

            if ($event->isWork()) {
                $this->patience()->work();
            } elseif ($event->isAnswer()) {
                $this->patience()->answer();
            }

            if ($event->isThreadStarted()) {
                $this->sessionId = $event->threadId();
            }

            if ($event->isAgentMessage()) {
                $this->deliverMessage($event);
            }

            if ($event->isTurnCompleted()) {
                $this->notifyTokens($event->usedTokens());

                $this->deliver(DriverOutputType::TurnCompleted, $this->lastText);
            }

            $event->turnTrouble()->forAll($this->patience()->giveUp(...));

            if ($event->isTurnFailed()) {
                $type = $event->isSignInRefused() ? DriverOutputType::SignInRefused : DriverOutputType::TurnFailed;

                $this->deliver($type, $event->failureMessage());
            }

            if ($event->isTurnEnd()) {
                return;
            }
        }
    }

    /**
     * Delivers an agent message as output and keeps its text.
     */
    private function deliverMessage(ExecEvent $event): void
    {
        $this->lastText = $event->agentText();

        $this->deliver(DriverOutputType::Text, $this->lastText);
    }
}
