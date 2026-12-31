<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\RefusableCommandSource;
use App\Engine\Domains\Contracts\Journal;

/**
 * The commands that a state of any running domain can refuse.
 */
final class RefusableCommandRegistry
{
    /**
     * What each running domain says of its states, read once.
     *
     * @var list<RefusableCommandSource>
     */
    private array $sources;

    public function __construct(private readonly Journal $journal) {}

    /**
     * Whether a state can refuse this call of the command.
     */
    public function isRefusable(Command $command): bool
    {
        $this->sources ??= $this->journal->extensions()->implementing(RefusableCommandSource::class)->make();

        return array_any(
            $this->sources,
            static fn (RefusableCommandSource $source): bool => $source->isRefusable($command),
        );
    }
}
