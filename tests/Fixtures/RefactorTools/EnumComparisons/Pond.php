<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

final class Pond
{
    /**
     * @var array<string, Pond>
     */
    public array $ponds = [];

    public Season|null $frozen = null;

    public Season $current = Season::Summer;

    public function isBusy(string $id): bool
    {
        $season = $this->ponds[$id]->current ?? null;

        return $season === Season::Summer;
    }

    public function isFrozen(Pond|null $pond): bool
    {
        if ($pond?->current === Season::Winter) {
            return true;
        }

        if ($this->frozen !== Season::Winter) {
            return false;
        }

        $isLate = in_array($this->frozen, [Season::Winter, Season::Autumn], true);
        $isEarly = ! in_array($this->frozen, [Season::Spring], true);
        $isNow = $this->current === Season::Winter;

        return $isLate && $isEarly && $isNow;
    }

    public function isUnsure(array $seasons): bool
    {
        return $seasons[0] === Season::Summer;
    }
}
