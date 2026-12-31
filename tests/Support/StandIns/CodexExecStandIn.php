<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

use Closure;
use Override;

/**
 * One call of `codex exec` that is not there: it answers the prompt it was given and ends.
 */
final class CodexExecStandIn extends ProgramStandIn
{
    /**
     * @param  Closure(string): ProviderCase  $caseOf
     * @param  Closure(): void  $onSilence
     * @param  string  $model  the model it was started with
     */
    public function __construct(Closure $caseOf, Closure $onSilence, private readonly string $model)
    {
        parent::__construct($caseOf, $onSilence);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(string $line): void
    {
        $this->put(['type' => 'thread.started', 'thread_id' => '00000000-0000-4000-8000-000000000002']);

        if (($this->caseOf)($this->model) !== ProviderCase::Answers) {
            $refusal = ['type' => 'error', 'message' => 'Reconnecting... 1/5 (the server is overloaded)'];

            $this->put($refusal, 1, $refusal, 365);

            return;
        }

        $this->put(
            ['type' => 'item.completed', 'item' => ['type' => 'agent_message', 'text' => 'apple']],
            ['type' => 'turn.completed', 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]],
        );
    }
}
