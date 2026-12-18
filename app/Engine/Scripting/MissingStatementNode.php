<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * A stored statement whose words no domain that is on registers now, read back so the rest of its script can be read; it
 * does nothing.
 */
final class MissingStatementNode extends ScriptNode
{
    public function __construct(
        #[MapInputName('type')]
        public readonly string $words,
        public readonly int $line,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return $this->words;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function summary(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ScriptRun $run): iterable
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void {}
}
