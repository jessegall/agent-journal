<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * A stored comparison or question whose words no domain that is on registers now, read back so the rest of its script
 * can be read; it never holds.
 */
final class MissingConditionNode extends ConditionNode
{
    public function __construct(
        #[MapInputName('type')]
        public readonly string $words,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function word(): string
    {
        return $this->words;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void {}
}
