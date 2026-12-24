<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Publishing\Contracts\InternalAgentSource;

/**
 * Reads which agents the journal uses for itself, from every part that brings some.
 */
final readonly class InternalAgentReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The ids of those agents' actors.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        return $this->journal->extensions()
            ->implementing(InternalAgentSource::class)
            ->gather(static fn (InternalAgentSource $source): array => $source->internalActorIds());
    }
}
