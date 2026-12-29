<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Illuminate\Contracts\Config\Repository;

/**
 * Reads when the web server of the journal started.
 */
final readonly class JournalStartReader
{
    public function __construct(private Repository $config) {}

    /**
     * The start in seconds; none where nothing set it, such as in a journal that does not run its own server.
     *
     * @return Option<int>
     */
    public function startedAt(): Option
    {
        return Option::fromValue($this->config->integer('journal.started_at'))
            ->filter(static fn (int $at): bool => $at > 0);
    }
}
