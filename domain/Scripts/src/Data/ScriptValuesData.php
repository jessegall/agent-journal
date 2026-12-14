<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * Values a run of a script reads, by the name the script calls them: what its trigger gave, or what its stores held.
 */
final class ScriptValuesData extends JournalData
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        #[Present]
        public readonly array $values,
    ) {}

    /**
     * The values by their name.
     *
     * @param  array<string, mixed>  $values
     * @return self
     */
    public static function byName(array $values): self
    {
        return self::from(['values' => $values]);
    }

    /**
     * These values with more beside them; a name given again keeps the value it had here.
     *
     * @param  array<string, mixed>  $more
     * @return self
     */
    public function besides(array $more): self
    {
        return self::byName([...$more, ...$this->values]);
    }
}
