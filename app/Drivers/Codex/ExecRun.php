<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Enums\DriverOutputType;
use PhpOption\Some;

/**
 * A Codex session held across `codex exec` calls, which print their thread, messages and the turn's end as JSON
 * lines; the thread is Codex's own, learnt from the first call.
 */
final class ExecRun extends OneShotRun
{
    /**
     * The options every call takes after its model: no git checkout asked for, and no approval or sandbox in the
     * agent's own container.
     */
    private const array OPTIONS = [
        '--skip-git-repo-check',
        '--dangerously-bypass-approvals-and-sandbox',
    ];

    private const string PROMPT_FROM_INPUT = '-';

    private string $lastText = '';

    protected function program(): string
    {
        return 'codex';
    }

    protected function argumentsFor(): array
    {
        $options = [
            '--json',
            '--model',
            $this->start->model,
            ...$this->effortOptions(),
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
    protected function readTurn(ProgramConnection $connection): void
    {
        $this->lastText = '';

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
                $this->deliver(DriverOutputType::TurnCompleted, $this->lastText);
            }

            if ($event->isTurnFailed()) {
                $this->deliver(DriverOutputType::TurnFailed, $event->failureMessage());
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
        $this->lastText = $event->agentText();
        $this->deliver(DriverOutputType::Text, $this->lastText);
    }

    /**
     * The options that set how hard the model reasons; none when the start leaves it to the program.
     *
     * @return list<string>
     */
    private function effortOptions(): array
    {
        return $this->start->effort->map(self::effortConfig(...))->getOrElse([]);
    }

    /**
     * The config option that sets the reasoning effort.
     *
     * @return list<string>
     */
    private static function effortConfig(string $effort): array
    {
        return ['--config', "model_reasoning_effort=\"{$effort}\""];
    }
}
