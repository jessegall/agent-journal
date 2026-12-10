<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Drivers\OneShotRun;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Enums\DriverOutputType;

/**
 * A Codex conversation held across `codex exec` calls, which print their thread, messages and the turn's end as JSON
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

    private const array TURN_ENDS = [
        'turn.completed',
        'turn.failed',
    ];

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
            ...self::OPTIONS,
        ];

        if ($this->sessionId === '') {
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
            $this->sessionId,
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
            $line = JsonLine::fromText($text);
            $type = $line->text('type');

            match ($type) {
                'thread.started' => $this->sessionId = $line->text('thread_id'),
                'item.completed' => $this->deliverMessage($line),
                'turn.completed' => $this->deliver(DriverOutputType::TurnCompleted, $this->lastText),
                'turn.failed' => $this->deliver(DriverOutputType::TurnFailed, $line->text('error', 'message')),
                default => null,
            };

            if (in_array($type, self::TURN_ENDS, true)) {
                return;
            }
        }

        $this->deliver(DriverOutputType::TurnFailed, $this->lastText);
    }

    /**
     * Delivers an agent message line as output and keeps its text.
     */
    private function deliverMessage(JsonLine $line): void
    {
        if ($line->text('item', 'type') === 'agent_message') {
            $this->lastText = $line->text('item', 'text');
            $this->deliver(DriverOutputType::Text, $this->lastText);
        }
    }
}
