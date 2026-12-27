<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Dto\RunOrigin;
use Override;

/**
 * The session starts the current request prepared, kept only while the request runs: the instruction file read as the
 * call came in, and the reply that was sent. Nothing of them is written anywhere else.
 */
final class PreparedStartRegistry implements Contracts\PreparedStartRegistry
{
    /**
     * The prepared starts, by their hook id.
     *
     * @var array<string, PreparedStart>
     */
    private array $starts = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keep(
        RunOrigin $origin,
        string $hookId,
        bool $isAfterCompaction,
        Option $hook = new None(),
    ): void {
        $this->starts[$hookId] = new PreparedStart($origin, $hookId, $isAfterCompaction, $hook);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function get(RunOrigin $origin, string $hookId): Option
    {
        return Option::fromArraysValue($this->starts, $hookId)->filter(
            static fn (PreparedStart $start): bool => $start->origin->equals($origin),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget(string $hookId): void
    {
        unset($this->starts[$hookId]);
    }
}
