<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Data\JournalResource;
use Illuminate\Support\Collection;

/**
 * A lantern as it is sent out, with the answer to its question.
 */
final class LanternResource extends JournalResource
{
    /**
     * @param  string  $label
     * @param  bool  $isLit
     * @param  bool  $isBrighterThan
     * @param  Collection<int, BoxResource>  $wicks
     */
    public function __construct(
        public readonly string $label,
        public readonly bool $isLit,
        public readonly bool $isBrighterThan = false,
        public readonly Collection $wicks = new Collection(),
    ) {}
}
