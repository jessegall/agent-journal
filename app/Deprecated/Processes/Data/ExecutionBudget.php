<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Same;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The resources one start may use: every limit above zero, memory and swap equal, and none above
 * the host's maxima for one subagent.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapName(SnakeCaseMapper::class)]
final class ExecutionBudget extends Data
{
    private const int GIB = 1024 * 1024 * 1024;

    private const int MIB = 1024 * 1024;

    public const int MOST_CPU_CORES = 8;

    public const int MOST_MEMORY_BYTES = 16 * self::GIB;

    public const int MOST_PROCESSES = 1024;

    public const int MOST_WORKSPACE_BYTES = 50 * self::GIB;

    public const int DEFAULT_HOME_BYTES = 64 * self::MIB;

    public function __construct(
        #[Between(1, self::MOST_CPU_CORES)]
        public readonly int $cpuCores,
        #[Between(1, self::MOST_MEMORY_BYTES)]
        public readonly int $memoryBytes,
        #[Same('memory_bytes')]
        public readonly int $memorySwapBytes,
        #[Between(1, self::MOST_PROCESSES)]
        public readonly int $processes,
        #[Min(1)]
        public readonly int $openFiles,
        #[Min(1)]
        public readonly int $temporaryBytes,
        #[Min(1)]
        public readonly int $homeBytes,
        #[Between(1, self::MOST_WORKSPACE_BYTES)]
        public readonly int $workspaceBytes,
        #[Min(1)]
        public readonly int $wallSeconds,
    ) {}

    public static function agent(): self
    {
        return new self(
            4,
            8 * self::GIB,
            8 * self::GIB,
            512,
            4096,
            self::GIB,
            256 * self::MIB,
            20 * self::GIB,
            12 * 3600,
        );
    }

    /**
     * The per-start defaults: 2 cores, 4 GiB memory and swap, 256 processes, 1,024 files, 256 MiB tmp, a 64 MiB home,
     * a 10 GiB workspace and six hours.
     */
    public static function defaults(): self
    {
        return new self(
            2,
            4 * self::GIB,
            4 * self::GIB,
            256,
            1024,
            256 * self::MIB,
            self::DEFAULT_HOME_BYTES,
            10 * self::GIB,
            6 * 3600,
        );
    }
}
