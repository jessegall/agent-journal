<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Secrets\Contracts\SecretShare;

/**
 * Reads which secrets are shared with an agent, over every way to share one.
 */
final readonly class SharedSecretReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The ids of the secrets the agent can use without a message.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function idsFor(string $agentId): array
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(SecretShare::class)->make() as $share) {
            $ids = [...$ids, ...$share->secretIdsFor($agentId)];
        }

        return array_values(array_unique($ids));
    }
}
