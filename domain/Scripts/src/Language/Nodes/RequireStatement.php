<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

use App\Engine\States\StateResponse;
use Domain\Scripts\Language\ScriptRun;

/**
 * REQUIRE with the condition that must hold, and the condition as it was written: when it does not hold, the hook is
 * refused.
 */
final readonly class RequireStatement implements Statement
{
    public function __construct(public Condition $condition, public string $conditionText, public int $line) {}

    /**
     * Denies the hook when the condition does not hold.
     */
    public function run(ScriptRun $run): iterable
    {
        if (! $this->condition->holds($run->objects)) {
            yield StateResponse::deny("Required: {$this->conditionText}");
        }
    }

    public function assertRunnable(): void {}

    public function operands(): array
    {
        return $this->condition->operands();
    }

    public function keyword(): string
    {
        return 'REQUIRE';
    }

    public function summary(): string
    {
        return $this->conditionText;
    }
}
