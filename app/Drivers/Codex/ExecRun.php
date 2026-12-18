<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\ProgramConnection;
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
    private const array OPTIONS = [
        '--skip-git-repo-check',
        '--dangerously-bypass-approvals-and-sandbox',
    ];

    /**
     * The prompt from input.
     */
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
    protected function program(): string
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
            ...HookProtocol::effortArguments($this->start),
            ...HookProtocol::instructionArguments($this->start),
            ...self::OPTIONS,
        ];

        if ($this->sessionId->isEmpty()) {
            return [
                'exec',
                ...$options,
                self::PROMPT_FROM_INPUT,
            ];
        }

        return [
            'exec',
            'resume',
            ...$options,
            $this->sessionId(),
            self::PROMPT_FROM_INPUT,
        ];
    }

    /**
     * Reads the call's lines, delivering each agent message, until the turn ends or the call does without ending it.
     */
    #[Override]
    protected function readTurn(ProgramConnection $connection): void
    {
        $this->lastText = None::create();

        foreach (self::linesOf($connection) as $text) {
            $event = ExecEvent::fromText($text);

            if ($event->isThreadStarted()) {
                $threadId = $event->threadId();

                $this->sessionId = Some::create($threadId);
            }

            if ($event->isAgentMessage()) {
                $this->deliverMessage($event);
            }

            if ($event->isTurnCompleted()) {
                $this->notifyTokens($event->usedTokens());

                $this->deliver(DriverOutputType::TurnCompleted, $this->lastText);
            }

            if ($event->isTurnFailed()) {
                $this->deliver(DriverOutputType::TurnFailed, Option::fromText($event->failureMessage()));
            }

            if ($event->isTurnEnd()) {
                return;
            }
        }

        $this->deliver(DriverOutputType::TurnFailed, $this->lastText);
    }

    /**
     * Delivers an agent message as output and keeps its text.
     */
    private function deliverMessage(ExecEvent $event): void
    {
        $this->lastText = Option::fromText($event->agentText());

        $this->deliver(DriverOutputType::Text, $this->lastText);
    }
}
