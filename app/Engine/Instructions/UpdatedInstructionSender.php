<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Publishing\Jobs\UpdateStartedAgent;
use App\Engine\Publishing\RunningAgentReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;

/**
 * Brings the agents that run up to date once an update of the journal ships other instructions, as nobody publishes those.
 */
final readonly class UpdatedInstructionSender
{
    /**
     * The cache key of the digest of the instructions sent last.
     */
    private const string DIGEST_KEY = 'instructions:shipped-digest';

    public function __construct(
        private InstructionReader $reader,
        private Journal $journal,
        private Repository $cache,
        private RunningAgentReader $running,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues the update of each agent that runs; nothing while the shipped instructions are those sent last.
     */
    public function __invoke(): void
    {
        $digest = $this->shippedDigest();

        if ($this->cache->get(self::DIGEST_KEY) === $digest) {
            return;
        }

        foreach ($this->running->actorIdsWithVersionInUse() as $actorId) {
            $this->jobs->dispatch(new UpdateStartedAgent($actorId));
        }

        $this->cache->forever(self::DIGEST_KEY, $digest);
    }

    /**
     * The digest of every instruction the journal and its domains ship.
     */
    private function shippedDigest(): string
    {
        $pieces = $this->reader->shippedPieces($this->journal->domains()->make());
        $digests = array_map(static fn (Instruction $piece): string => hash('sha256', $piece->text), $pieces);
        $keys = array_column($pieces, 'key');

        return hash('sha256', implode("\n", [...$keys, ...$digests]));
    }
}
