<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * Records the memory of the computer a terminal is on, which its waiter sends with a request now and then.
 */
final readonly class MachineMemoryRecorder
{
    /**
     * The header with all the memory in bytes and whether the computer is short of it, as total=<bytes>,short=<yes or no>.
     */
    public const string MEMORY_HEADER = 'Journal-Machine-Memory';

    /**
     * The header that answers it with the bytes one container of the agent may use.
     */
    public const string CONTAINER_HEADER = 'Journal-Container-Memory';

    public function __construct(private ReportedMemoryCache $reports, private MachineShares $shares) {}

    /**
     * Records the memory in the agent's request; most requests hold none, and one that cannot be read is left out.
     */
    public function record(string $actorId, Request $request): void
    {
        foreach (Option::fromValue($request->header(self::MEMORY_HEADER)) as $header) {
            if (preg_match('/^total=([1-9]\d{8,14}),short=(yes|no)$/', (string) $header, $found) === 1) {
                $this->reports->record($actorId, new ReportedMemory((int) $found[1], $found[2] === 'yes'));
            }
        }
    }

    /**
     * The headers that answer the request: how much one container may use, for a request that told the memory.
     *
     * @return array<string, string>
     */
    public function answerTo(Request $request): array
    {
        if (! $request->hasHeader(self::MEMORY_HEADER)) {
            return [];
        }

        return $this->shares->containerBytes()
            ->map(static fn (int $bytes): array => [self::CONTAINER_HEADER => (string) $bytes])
            ->getOrElse([]);
    }
}
