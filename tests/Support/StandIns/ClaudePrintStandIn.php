<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

use Closure;
use Override;

/**
 * One call of `claude --print` that is not there: it goes on with the models it was given itself, and prints the answer
 * alone, or that no model answered.
 */
final class ClaudePrintStandIn extends ProgramStandIn
{
    /**
     * @param  Closure(string): ProviderCase  $caseOf
     * @param  Closure(): void  $onSilence
     * @param  string  $model  the model it was started with
     * @param  list<string>  $fallback  the models it goes on with
     */
    public function __construct(
        Closure $caseOf,
        Closure $onSilence,
        private readonly string $model,
        private readonly array $fallback,
    ) {
        parent::__construct($caseOf, $onSilence);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(string $line): void
    {
        $answers = fn (string $model): bool => ($this->caseOf)($model) === ProviderCase::Answers;

        $this->put(array_any([$this->model, ...$this->fallback], $answers) ? 'apple' : 'API Error: 529 Overloaded');
    }
}
