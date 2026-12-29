<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

/**
 * A crate whose values have no default of their own, but for being sturdy.
 */
final class CrateData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $owner
     * @param  list<string>  $items
     * @param  Collection<int, string>  $signs
     * @param  bool  $isFull
     * @param  bool|Optional  $isLocked
     * @param  bool  $isSturdy
     */
    public function __construct(
        public readonly string $label,
        #[Trimmed]
        public readonly Option $owner,
        public readonly array $items,
        public readonly Collection $signs,
        public readonly bool $isFull,
        public readonly bool|Optional $isLocked,
        public readonly bool $isSturdy = true,
    ) {}
}
