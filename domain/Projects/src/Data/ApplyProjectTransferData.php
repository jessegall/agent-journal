<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The files the owner chose to send, with the digest of the machine's list they looked at, and whether they go into a
 * separate copy instead of the project's own files.
 */
final class ApplyProjectTransferData extends JournalData
{
    /**
     * @param  string  $machineListDigest
     * @param  list<string>  $paths
     * @param  bool  $isSeparateCopy
     */
    public function __construct(
        #[Filled]
        public readonly string $machineListDigest,
        #[Min(1)]
        public readonly array $paths,
        public readonly bool $isSeparateCopy = false,
    ) {}
}
