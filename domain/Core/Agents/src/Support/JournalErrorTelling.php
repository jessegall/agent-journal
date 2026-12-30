<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Log\Context\Repository;

/**
 * Marks the work of telling agents of errors of the journal, so an error that comes from it tells no agent again. The
 * mark is kept in Laravel's Context, so it goes along with the jobs that work queues.
 */
#[Scoped]
final readonly class JournalErrorTelling
{
    private const string KEY = 'telling_journal_errors';

    public function __construct(private Repository $context) {}

    /**
     * Whether the work done now comes from telling an agent.
     */
    public function isTelling(): bool
    {
        return $this->context->getHidden(self::KEY) === true;
    }

    /**
     * Does the work as part of telling an agent.
     *
     * @param  Closure(): mixed  $work
     */
    public function during(Closure $work): void
    {
        $was = $this->isTelling();

        $this->context->addHidden(self::KEY, true);

        try {
            $work();
        } finally {
            if (! $was) {
                $this->context->forgetHidden(self::KEY);
            }
        }
    }
}
