<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The files the owner chose to send, with the digest of the machine's list they looked at, whether they go into a separate
 * copy instead of the project's own files, and whether the machine's history goes along.
 */
final class ApplyProjectTransferData extends CommandData
{
    /**
     * @param  string  $machineListDigest
     * @param  list<string>  $paths
     * @param  bool  $isSeparateCopy
     * @param  bool  $includesHistory
     */
    public function __construct(
        #[Filled]
        public readonly string $machineListDigest,
        #[Min(1)]
        public readonly array $paths,
        public readonly bool $isSeparateCopy = false,
        public readonly bool $includesHistory = false,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $machineListDigest
     * @param  list<string>  $paths
     * @param  bool  $isSeparateCopy
     * @param  bool  $includesHistory
     * @return static
     */
    public static function new(
        string $machineListDigest,
        array $paths,
        bool $isSeparateCopy = false,
        bool $includesHistory = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
