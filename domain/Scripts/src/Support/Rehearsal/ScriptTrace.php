<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Domains\ScriptCatalogue;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Data\ScriptStageEffect;
use Domain\Scripts\Data\ScriptTraceStep;
use Domain\Scripts\Enums\ScriptEffectType;

/**
 * @deprecated
 */
final class ScriptTrace
{
    /**
     * @var list<ScriptTraceStep>
     */
    public private(set) array $steps = [];

    public function start(string $trigger, string $next): void
    {
        $this->steps[] = ScriptTraceStep::from([
            'node' => $trigger,
            'label' => $trigger,
            'port' => 'start',
            'next' => $next,
        ]);
    }

    /**
     * @param  list<ScriptStageEffect>  $effects
     */
    public function take(
        string $node,
        Instruction $step,
        string|null $port,
        array $effects = [],
    ): void {
        $next = $port === null ? null : $step->successors[$port];

        $this->steps[] = ScriptTraceStep::from([
            'node' => $node,
            'label' => $step->label(),
            'port' => $port,
            'next' => $next,
            'effects' => $effects,
        ]);
    }

    public function guidance(string $node, Instruction $step, string $text): void
    {
        $effect = ScriptStageEffect::from(['type' => ScriptEffectType::Guidance, 'text' => $text]);
        $this->take($node, $step, 'returned', [$effect]);
    }

    /**
     * @param  Command<mixed>  $command
     */
    public function dispatched(string $node, Instruction $step, Command $command): void
    {
        if ($this->isSendMessageCommand($command)) {
            $effect = ScriptStageEffect::from([
                'type' => ScriptEffectType::Message,
                'text' => $command->body,
                'inbox' => $command->inboxId,
            ]);

            $this->take($node, $step, 'passed', [$effect]);

            return;
        }

        $name = ScriptCatalogue::nameOf($command::class);
        $effect = ScriptStageEffect::from(['type' => ScriptEffectType::Command, 'text' => $name]);
        $this->take($node, $step, 'passed', [$effect]);
    }

    /**
     * @param  Command<*>  $command
     *
     * @phpstan-assert-if-true SendMessageCommand $command
     */
    private function isSendMessageCommand(Command $command): bool
    {
        return $command instanceof SendMessageCommand;
    }
}
