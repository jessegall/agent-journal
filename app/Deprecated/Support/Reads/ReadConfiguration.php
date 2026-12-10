<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads;

use App\Deprecated\Support\Reads\Exceptions\ReadLimitInvalid;
use Illuminate\Container\Attributes\Config;

/**
 * The configured bounds of a read: how many rows a page shows unasked, and the most rows a page holds.
 *
 * @deprecated
 */
final readonly class ReadConfiguration
{
    public function __construct(
        #[Config('journal.reads.default_limit')]
        public int $defaultLimit,
        #[Config('journal.reads.page_max')]
        public int $pageMax,
    ) {}

    /**
     * @throws ReadLimitInvalid
     */
    public function assertValid(): void
    {
        if ($this->hasInvalidDefaultLimit()) {
            throw ReadLimitInvalid::configured($this->defaultLimit, $this->pageMax);
        }
    }

    private function hasInvalidDefaultLimit(): bool
    {
        return $this->defaultLimit < 1 || $this->defaultLimit > $this->pageMax;
    }
}
