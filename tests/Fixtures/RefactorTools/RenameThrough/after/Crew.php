<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameThrough;

/**
 * Calls the method on both.
 */
final class Crew
{
    public function __construct(private Boat $boat, private Flagpole $pole) {}

    /**
     * @param  list<string>  $sails
     * @return list<string>
     */
    public function work(array $sails): array
    {
        return [...array_map($this->boat->rigging()->hoist(...), $sails), $this->boat->rigging()->hoist('main'), $this->pole->hoist('flag')];
    }
}
