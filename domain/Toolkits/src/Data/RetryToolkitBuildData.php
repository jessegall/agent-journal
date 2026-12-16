<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Optional;

/**
 * A retry of a build: the version the page showed, which must still be the build's; an agent retries the build as it
 * is now and sends none.
 */
final class RetryToolkitBuildData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int|Optional $version,
    ) {}

    /**
     * Whether the retry was requested at another version than this one.
     */
    public function isStaleAt(int $version): bool
    {
        return is_int($this->version) && $this->version !== $version;
    }
}
