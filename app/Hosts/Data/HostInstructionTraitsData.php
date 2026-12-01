<?php

declare(strict_types=1);

namespace App\Hosts\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What protocol/host.json says of one instruction type: whether it is about one process or the host, the process type it
 * needs, the type of its payload (none for an instruction that carries none), what it does to its process and after a
 * restart, and whether it waits for its runs' own deadlines beyond the usual time to be claimed.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class HostInstructionTraitsData extends Data
{
    public function __construct(
        public readonly string $scope,
        public readonly string $processType,
        public readonly string|null $payload,
        public readonly string $reply,
        public readonly bool $opens = false,
        public readonly bool $isInput = false,
        public readonly bool $endsProcess = false,
        public readonly bool $isRepeatable = false,
        public readonly bool $lastsForItsRuns = false,
        // Left out, an instruction is offered again after a restart unless it is an input.
        public readonly bool|null $offeredAgainAfterRestart = null,
    ) {}

    public function isHostWide(): bool
    {
        return $this->scope === 'host';
    }

    public function isOfferedAgainAfterRestart(): bool
    {
        return $this->offeredAgainAfterRestart ?? ! $this->isInput;
    }
}
