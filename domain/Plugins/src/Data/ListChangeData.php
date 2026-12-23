<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;

/**
 * What one list gains and loses from one release to another, such as its skills or its permissions.
 */
final class ListChangeData extends JournalData
{
    /**
     * @param  list<string>  $added
     * @param  list<string>  $removed
     */
    public function __construct(public readonly array $added, public readonly array $removed) {}

    /**
     * The change from the list before to the list after.
     *
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return self
     */
    public static function between(array $before, array $after): self
    {
        $added = array_values(array_diff($after, $before));
        $removed = array_values(array_diff($before, $after));

        return self::from([
            'added' => $added,
            'removed' => $removed,
        ]);
    }

    /**
     * Whether the list gains anything.
     */
    public function isGrown(): bool
    {
        return $this->added !== [];
    }
}
