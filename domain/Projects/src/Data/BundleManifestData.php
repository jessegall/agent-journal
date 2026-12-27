<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The size and digest of a complete Git bundle before it is sent in parts.
 */
final class BundleManifestData extends JournalData implements InstanceComparator
{
    use ComparesInstances;

    public const int PART_SIZE = 4 * 1024 * 1024;

    private const int MAX_SIZE = PHP_INT_MAX - self::PART_SIZE;

    public function __construct(
        #[Min(1), Max(self::MAX_SIZE)]
        public readonly int $bytes,
        #[Regex('/\A[a-f0-9]{64}\z/')]
        public readonly string $digest,
    ) {}

    /**
     * Whether the two manifests describe the same file.
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->bytes === $other->bytes && $this->digest === $other->digest;
    }

    /**
     * The expected byte count of a part, with zero beyond the bundle's end.
     */
    public function bytesAt(int $part): int
    {
        if ($part < 0 || $part >= $this->parts()) {
            return 0;
        }

        return max(0, min(self::PART_SIZE, $this->bytes - $part * self::PART_SIZE));
    }

    /**
     * How many parts are needed to reconstruct the bundle.
     */
    public function parts(): int
    {
        return intdiv($this->bytes + self::PART_SIZE - 1, self::PART_SIZE);
    }
}
